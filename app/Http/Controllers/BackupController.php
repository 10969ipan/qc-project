<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BackupController extends Controller
{
    protected string $backupDir = 'backups';

    public function __construct()
    {
        // Safe directory initialization
        try {
            if (!Storage::disk('local')->exists($this->backupDir)) {
                Storage::disk('local')->makeDirectory($this->backupDir);
            }
        } catch (\Throwable $e) {
            Log::error('BackupController directory initialization error: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan daftar file backup full system.
     */
    public function index()
    {
        try {
            if (!Storage::disk('local')->exists($this->backupDir)) {
                Storage::disk('local')->makeDirectory($this->backupDir);
            }

            $this->cleanupStaleProgressFiles();

            $files = Storage::disk('local')->files($this->backupDir);
            $backups = [];

            foreach ($files as $file) {
                $name = basename($file);
                if (str_starts_with($name, 'restore_progress_')) {
                    continue;
                }
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if ($ext === 'sql' || $ext === 'json') {
                    $backups[] = [
                        'filename' => $name,
                        'path' => $file,
                        'size' => $this->formatBytes(Storage::disk('local')->size($file)),
                        'created_at' => date('Y-m-d H:i:s', Storage::disk('local')->lastModified($file)),
                        'type' => str_contains($name, 'module_') ? 'Per-Menu' : 'Full Database',
                    ];
                }
            }

            // Sort descending by creation date
            usort($backups, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));

            return response()->json([
                'status' => 'success',
                'backups' => $backups
            ]);
        } catch (\Throwable $e) {
            Log::error('BackupController index error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat daftar backup: ' . $e->getMessage(),
                'backups' => []
            ], 500);
        }
    }

    /**
     * Buat Full Backup Database (.sql) dengan Streaming Memory-Efficient + Realtime Progress
     */
    public function createFullBackup(Request $request)
    {
        $backupId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('backup_id', ''));

        $this->disableDebugbarAndQueryLog();

        // Lepas session lock agar polling progress tidak terblokir selama proses mysqldump
        if ($request->hasSession()) {
            $request->session()->save();
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        $this->cleanupStaleProgressFiles();

        $progressFile = $backupId !== ''
            ? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qc_backup_progress_' . $backupId . '.json'
            : null;

        $filename = 'backup_full_' . date('Y-m-d_H-i-s') . '.sql';
        $relativeFilePath = $this->backupDir . '/' . $filename;
        $fullPath = Storage::disk('local')->path($relativeFilePath);
        $tmpPath = $fullPath . '.tmp';

        try {
            @ini_set('memory_limit', '2048M');
            @set_time_limit(0);

            if ($progressFile !== null) {
                $dbName = DB::getDatabaseName();
                $estRow = DB::selectOne(
                    'SELECT COALESCE(SUM(DATA_LENGTH), 0) AS total_bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?',
                    [$dbName]
                );
                $estimatedBytes = (int) ($estRow->total_bytes ?? 0);

                @file_put_contents($progressFile, json_encode([
                    'stage' => 'dumping',
                    'percent' => 5,
                    'target_file' => $tmpPath,
                    'estimated_bytes' => $estimatedBytes,
                    'message' => 'Menjalankan dump database...',
                ]), LOCK_EX);
            }

            $this->generateDatabaseDumpToFile($tmpPath);

            if (!is_file($tmpPath) || !@rename($tmpPath, $fullPath)) {
                throw new \RuntimeException('Gagal memindahkan file backup sementara ke lokasi final.');
            }

            $size = Storage::disk('local')->size($relativeFilePath);
            $sizeInGB = $size / (1024 * 1024 * 1024);
            $isLarge = $sizeInGB >= 2.0;

            if ($progressFile !== null) {
                @file_put_contents($progressFile, json_encode([
                    'stage' => 'completed',
                    'percent' => 100,
                    'target_file' => $fullPath,
                    'estimated_bytes' => $size,
                    'message' => 'Backup database selesai!',
                ]), LOCK_EX);
            }

            $message = 'Full Database Backup berhasil dibuat!';
            if ($isLarge) {
                $message .= ' (Perhatian: File berukuran sangat besar: ' . $this->formatBytes($size) . ')';
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'filename' => $filename,
                'size' => $this->formatBytes($size),
                'is_large' => $isLarge,
                'size_bytes' => $size
            ]);
        } catch (\Throwable $e) {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
            if ($progressFile !== null) {
                @file_put_contents($progressFile, json_encode([
                    'stage' => 'failed',
                    'percent' => 100,
                    'message' => $e->getMessage(),
                ]), LOCK_EX);
            }
            Log::error('Full Backup Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat backup: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Pantau progress backup secara realtime dengan membaca ukuran file output (0 query tambahan).
     */
    public function backupProgress(string $backupId)
    {
        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $backupId);
        if ($safeId === '') {
            return response()->json(['stage' => 'waiting', 'percent' => 0, 'message' => 'Menyiapkan backup...']);
        }

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qc_backup_progress_' . $safeId . '.json';
        if (!is_file($path)) {
            return response()->json(['stage' => 'waiting', 'percent' => 5, 'message' => 'Menyiapkan koneksi database...']);
        }

        $data = json_decode((string) @file_get_contents($path), true);
        if (!is_array($data)) {
            return response()->json(['stage' => 'waiting', 'percent' => 5, 'message' => 'Memproses backup...']);
        }

        if (($data['stage'] ?? '') === 'dumping' && !empty($data['target_file'])) {
            $targetFile = (string) $data['target_file'];
            clearstatcache(true, $targetFile);
            $written = is_file($targetFile) ? (int) @filesize($targetFile) : 0;
            $estimated = (int) ($data['estimated_bytes'] ?? 0);

            $percent = $estimated > 0
                ? min(95, max(5, (int) round(($written / $estimated) * 95)))
                : ($written > 0 ? 50 : 5);

            $writtenText = $this->formatBytes($written);
            $estText = ($estimated > 0 && $written <= $estimated)
                ? ' / ~' . $this->formatBytes($estimated)
                : '';

            return response()->json([
                'stage' => 'dumping',
                'percent' => $percent,
                'message' => "Menulis file SQL: {$writtenText}{$estText}",
            ]);
        }

        return response()->json([
            'stage' => $data['stage'] ?? 'waiting',
            'percent' => (int) ($data['percent'] ?? 0),
            'message' => (string) ($data['message'] ?? ''),
        ]);
    }

    /**
     * Download file backup menggunakan chunked streaming (aman untuk file > 500 MB tanpa memakan RAM).
     */
    public function downloadBackup(string $filename)
    {
        $filename = basename($filename);
        $filePath = $this->backupDir . '/' . $filename;

        if (!Storage::disk('local')->exists($filePath)) {
            return redirect()->back()->with('error', 'File backup tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $fileSize = @filesize($fullPath);

        @set_time_limit(0);

        $headers = [
            'Content-Type'      => 'application/sql',
            'Cache-Control'     => 'no-store, no-cache, must-revalidate',
            'X-Accel-Buffering' => 'no',
        ];
        if ($fileSize !== false) {
            $headers['Content-Length'] = (string) $fileSize;
        }

        return response()->streamDownload(function () use ($fullPath) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $stream = fopen($fullPath, 'rb');
            if ($stream === false) {
                return;
            }

            while (!feof($stream)) {
                echo fread($stream, 1024 * 1024);
                flush();
            }

            fclose($stream);
        }, $filename, $headers);
    }

    /**
     * Hapus file backup.
     */
    public function deleteBackup(string $filename)
    {
        $filename = basename($filename);
        $filePath = $this->backupDir . '/' . $filename;

        if (Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
            return response()->json(['status' => 'success', 'message' => 'File backup berhasil dihapus.']);
        }

        return response()->json(['status' => 'error', 'message' => 'File tidak ditemukan.'], 404);
    }

    public function restoreProgress(string $restoreId)
    {
        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $restoreId);
        if ($safeId === '') {
            return response()->json(['stage' => 'waiting', 'percent' => 0, 'message' => 'Menunggu proses...']);
        }

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qc_restore_progress_' . $safeId . '.json';
        if (!is_file($path)) {
            return response()->json(['stage' => 'waiting', 'percent' => 0, 'message' => 'Menunggu proses...']);
        }

        $data = json_decode((string) @file_get_contents($path), true);
        if (!is_array($data)) {
            return response()->json(['stage' => 'waiting', 'percent' => 0, 'message' => 'Memproses...']);
        }

        return response()->json($data);
    }

    protected function writeRestoreProgress(?string $restoreId, string $stage, int $percent, string $message): void
    {
        if (!$restoreId) {
            return;
        }
        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $restoreId);
        if ($safeId === '') {
            return;
        }

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qc_restore_progress_' . $safeId . '.json';
        @file_put_contents($path, json_encode([
            'stage' => $stage,
            'percent' => max(0, min(100, $percent)),
            'message' => $message,
            'updated_at' => time(),
        ]), LOCK_EX);
    }

    protected function disableDebugbarAndQueryLog(): void
    {
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }
        DB::disableQueryLog();
    }

    protected function cleanupStaleProgressFiles(int $maxAgeSeconds = 300): void
    {
        $tmpDir = sys_get_temp_dir();
        $cutoff = time() - $maxAgeSeconds;
        $patterns = [
            $tmpDir . DIRECTORY_SEPARATOR . 'qc_backup_progress_*.json',
            $tmpDir . DIRECTORY_SEPARATOR . 'qc_restore_progress_*.json',
            $tmpDir . DIRECTORY_SEPARATOR . 'qc_mysql_out_*',
            $tmpDir . DIRECTORY_SEPARATOR . 'qc_mysql_err_*',
        ];
        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                $mtime = @filemtime($file);
                if ($mtime !== false && $mtime < $cutoff) {
                    @unlink($file);
                }
            }
        }
    }

    /**
     * Restore Full System Database dengan Pre-Restore Snapshot otomatis.
     * Memprioritaskan binary native `mysql` CLI (10-50x lebih cepat untuk file ratusan MB)
     * dan fallback ke PHP streaming dengan AUTOCOMMIT=0 + UNIQUE_CHECKS=0 + batch COMMIT.
     */
    public function restoreFullBackup(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|max:2097152', // max 2GB (2097152 KB)
            'restore_id'  => 'nullable|string|max:64',
        ], [
            'backup_file.max' => 'Ukuran file restore melebihi batas maksimal 2GB. Gunakan per-menu import atau MySQL CLI server untuk restore file raksasa.'
        ]);

        $restoreId = $request->input('restore_id');

        $this->disableDebugbarAndQueryLog();

        // Lepas session lock agar polling progress tidak terblokir selama proses restore
        if ($request->hasSession()) {
            $request->session()->save();
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        $this->cleanupStaleProgressFiles();

        $snapshotFilename = 'pre_restore_snapshot_' . date('Y-m-d_H-i-s') . '.sql';
        $snapshotPath = Storage::disk('local')->path($this->backupDir . '/' . $snapshotFilename);
        $snapshotTmpPath = $snapshotPath . '.tmp';

        try {
            @ini_set('memory_limit', '2048M');
            @set_time_limit(0);

            $this->writeRestoreProgress($restoreId, 'snapshot', 25, 'Membuat pre-restore snapshot cadangan otomatis...');

            // 1. Buat Pre-Restore Snapshot otomatis ke file .tmp lalu rename saat sukses
            $this->generateDatabaseDumpToFile($snapshotTmpPath);
            if (!is_file($snapshotTmpPath) || !@rename($snapshotTmpPath, $snapshotPath)) {
                throw new \RuntimeException('Gagal menyimpan file pre-restore snapshot.');
            }

            // 2. Restore file SQL (prioritas native mysql CLI, fallback ke PHP batched streaming jika binary tidak ada)
            $file = $request->file('backup_file');
            $realPath = $file->getRealPath();
            $totalSizeText = $this->formatBytes((int) @filesize($realPath));

            $this->writeRestoreProgress($restoreId, 'restoring', 40, "Memulihkan database ({$totalSizeText})...");

            if (!$this->restoreDatabaseViaCli($realPath, $restoreId)) {
                $this->restoreDatabaseViaPhp($realPath, $restoreId);
            }

            $this->writeRestoreProgress($restoreId, 'completed', 100, 'Database berhasil di-restore!');

            return response()->json([
                'status' => 'success',
                'message' => 'Database berhasil di-restore! Pre-restore snapshot otomatis disimpan sebagai: ' . $snapshotFilename
            ]);
        } catch (\Throwable $e) {
            if (is_file($snapshotTmpPath)) {
                @unlink($snapshotTmpPath);
            }
            try {
                DB::statement('SET AUTOCOMMIT=1;');
                DB::statement('SET UNIQUE_CHECKS=1;');
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Throwable $ignored) {
            }
            $this->writeRestoreProgress($restoreId, 'failed', 100, $e->getMessage());
            Log::error('Restore Full Backup Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengembalikan database: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cari path binary mysql / mysqldump (Linux PATH & Windows Laragon).
     */
    protected function resolveMysqlBinary(string $binaryName): ?string
    {
        $isWindows = DIRECTORY_SEPARATOR === '\\';
        $exe = $isWindows ? ($binaryName . '.exe') : $binaryName;

        // 1. Cek PATH sistem
        $whichCmd = $isWindows ? ('where ' . escapeshellarg($binaryName) . ' 2>NUL') : ('which ' . escapeshellarg($binaryName) . ' 2>/dev/null');
        $found = @shell_exec($whichCmd);
        if (is_string($found) && trim($found) !== '') {
            $firstLine = trim(preg_split('/\r\n|\r|\n/', trim($found))[0] ?? '');
            if ($firstLine !== '' && is_file($firstLine)) {
                return $firstLine;
            }
        }

        // 2. Cek lokasi standar Linux / Laragon Windows
        $candidates = $isWindows
            ? array_merge(
                glob('D:\\laragon\\bin\\mysql\\*\\bin\\' . $exe) ?: [],
                glob('C:\\laragon\\bin\\mysql\\*\\bin\\' . $exe) ?: [],
                glob('C:\\xampp\\mysql\\bin\\' . $exe) ?: []
            )
            : ['/usr/bin/' . $exe, '/usr/local/bin/' . $exe, '/usr/local/mysql/bin/' . $exe];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Restore cepat menggunakan native `mysql` CLI dengan streaming 1MB chunk (hemat RAM, 20-50x lebih cepat).
     */
    protected function restoreDatabaseViaCli(string $sqlFilePath, ?string $restoreId = null): bool
    {
        $mysqlBin = $this->resolveMysqlBinary('mysql');
        if (!$mysqlBin || !function_exists('proc_open')) {
            return false;
        }

        $conn = config('database.connections.' . config('database.default'));
        $host = (string) ($conn['host'] ?? '127.0.0.1');
        $port = (string) ($conn['port'] ?? '3306');
        $user = (string) ($conn['username'] ?? 'root');
        $pass = (string) ($conn['password'] ?? '');
        $db   = (string) ($conn['database'] ?? '');

        $cmd = sprintf(
            '%s --host=%s --port=%s --user=%s --default-character-set=utf8mb4 %s',
            escapeshellarg($mysqlBin),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($user),
            escapeshellarg($db)
        );

        $env = array_merge($_ENV, $_SERVER);
        $env = array_filter($env, fn($v) => is_scalar($v));
        if ($pass !== '') {
            $env['MYSQL_PWD'] = $pass;
        }

        $stdoutFile = @tempnam(sys_get_temp_dir(), 'qc_mysql_out_') ?: null;
        $stderrFile = @tempnam(sys_get_temp_dir(), 'qc_mysql_err_') ?: null;

        // Tulis stdout/stderr ke file sementara agar tidak deadlock pada buffer pipe OS
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => $stdoutFile ? ['file', $stdoutFile, 'w'] : ['pipe', 'w'],
            2 => $stderrFile ? ['file', $stderrFile, 'w'] : ['pipe', 'w'],
        ];

        $proc = @proc_open($cmd, $descriptors, $pipes, null, $env);
        if (!is_resource($proc)) {
            if ($stdoutFile) {
                @unlink($stdoutFile);
            }
            if ($stderrFile) {
                @unlink($stderrFile);
            }
            return false;
        }

        $totalBytes = max(1, (int) @filesize($sqlFilePath));
        $totalText = $this->formatBytes($totalBytes);
        $bytesRead = 0;
        $lastReportedPct = 40;
        $pipeError = false;
        $genState = $this->newGeneratedColumnParserState();
        $writeBuffer = '';

        try {
            @fwrite($pipes[0], "SET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET AUTOCOMMIT=0;\n");
            $fh = fopen($sqlFilePath, 'rb');
            if ($fh) {
                while (($line = fgets($fh)) !== false) {
                    $bytesRead += strlen($line);
                    $processed = $this->processSqlLineForGeneratedColumns($line, $genState);
                    if ($processed !== null) {
                        $writeBuffer .= $processed;
                    }

                    if (strlen($writeBuffer) >= 1048576) {
                        $written = @fwrite($pipes[0], $writeBuffer);
                        $writeBuffer = '';
                        if ($written === false || $written === 0) {
                            $pipeError = true;
                            break;
                        }
                        $pct = 40 + (int) round(($bytesRead / $totalBytes) * 58);
                        if ($pct > $lastReportedPct) {
                            $lastReportedPct = min(98, $pct);
                            $sentText = $this->formatBytes($bytesRead);
                            $this->writeRestoreProgress(
                                $restoreId,
                                'restoring',
                                $lastReportedPct,
                                "Memulihkan via MySQL CLI: {$sentText} / {$totalText}"
                            );
                        }
                    }
                }
                fclose($fh);
            }

            $tail = $this->flushGeneratedColumnParserState($genState);
            if ($tail !== '') {
                $writeBuffer .= $tail;
            }
            if ($writeBuffer !== '' && !$pipeError) {
                $written = @fwrite($pipes[0], $writeBuffer);
                if ($written === false || $written === 0) {
                    $pipeError = true;
                }
            }

            if (!$pipeError) {
                @fwrite($pipes[0], "\nCOMMIT;\nSET AUTOCOMMIT=1;\nSET UNIQUE_CHECKS=1;\nSET FOREIGN_KEY_CHECKS=1;\n");
            }
            @fclose($pipes[0]);

            if (!$stdoutFile && isset($pipes[1])) {
                stream_get_contents($pipes[1]);
                @fclose($pipes[1]);
            }
            $stderr = $stderrFile
                ? trim((string) @file_get_contents($stderrFile))
                : (isset($pipes[2]) ? trim((string) stream_get_contents($pipes[2])) : '');
            if (!$stderrFile && isset($pipes[2])) {
                @fclose($pipes[2]);
            }

            $exitCode = proc_close($proc);
            if ($exitCode !== 0 || $pipeError) {
                $errMsg = $stderr !== '' ? $stderr : 'Proses MySQL CLI terhenti sebelum selesai.';
                throw new \RuntimeException('MySQL CLI error: ' . $errMsg);
            }

            return true;
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Native mysql CLI restore exception (fallback ke PHP): ' . $e->getMessage());
            return false;
        } finally {
            if ($stdoutFile && is_file($stdoutFile)) {
                @unlink($stdoutFile);
            }
            if ($stderrFile && is_file($stderrFile)) {
                @unlink($stderrFile);
            }
        }
    }

    protected function newGeneratedColumnParserState(): array
    {
        return [
            'generatedTables'   => [],
            'inCreateTable'     => null,
            'colIdx'            => 0,
            'keepIndices'       => [],
            'keepCols'          => [],
            'genCols'           => [],
            'streamingTable'    => null,
            'streamingKeepMap'  => [],
            'pendingTuple'      => '',
        ];
    }

    protected function processSqlLineForGeneratedColumns(string $line, array &$state): ?string
    {
        if ($state['inCreateTable'] !== null) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, ')')) {
                if (count($state['keepIndices']) < $state['colIdx'] && !empty($state['keepCols'])) {
                    $state['generatedTables'][$state['inCreateTable']] = [
                        'keepIndices' => $state['keepIndices'],
                        'keepMap'     => array_flip($state['keepIndices']),
                        'colList'     => '`' . implode('`,`', $state['keepCols']) . '`',
                        'genCols'     => array_flip($state['genCols']),
                    ];
                }
                $state['inCreateTable'] = null;
            } else {
                $colLine = (string) preg_replace('/^\/\*\!\d+\s*(.*?)\s*\*\/(,?)$/i', '$1$2', $trimmed);
                if (preg_match('/^`([^`]+)`\s+(.+)$/i', $colLine, $colMatch)) {
                    // Hapus string literal sebelum cek kata kunci generated agar COMMENT tidak salah terdeteksi
                    $defNoStr = (string) preg_replace("/'(?:\\\\.|''|[^'])*'/", "''", $colMatch[2]);
                    $isGenerated = (bool) preg_match('/\bGENERATED\s+ALWAYS\s+AS\s*\(|\bAS\s*\(.*\)\s*(?:VIRTUAL|STORED)\b/i', $defNoStr);
                    if (!$isGenerated) {
                        $state['keepIndices'][] = $state['colIdx'];
                        $state['keepCols'][] = $colMatch[1];
                    } else {
                        $state['genCols'][] = $colMatch[1];
                    }
                    $state['colIdx']++;
                }
            }
            return $line;
        }

        if ($state['streamingTable'] !== null) {
            $finished = false;
            $out = $this->rewriteTuplesChunk($line, $state['streamingKeepMap'], $finished, $state['pendingTuple']);
            if ($finished) {
                $state['streamingTable'] = null;
                $state['streamingKeepMap'] = [];
                $state['pendingTuple'] = '';
            }
            return $out !== '' ? $out : null;
        }

        if (preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?\s*\(/i', $line, $tblMatch)) {
            if (!str_ends_with(rtrim($line), ';')) {
                $state['inCreateTable'] = $tblMatch[1];
                $state['colIdx'] = 0;
                $state['keepIndices'] = [];
                $state['keepCols'] = [];
                $state['genCols'] = [];
            }
            return $line;
        }

        if (
            !empty($state['generatedTables'])
            && preg_match('/^\s*((?:INSERT(?:\s+IGNORE)?|REPLACE)\s+INTO\s+(?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?)(?:\s*\(([^)]+)\)\s*|\s+)VALUES\b(.*)$/is', $line, $insMatch)
            && isset($state['generatedTables'][$insMatch[2]])
        ) {
            $tName = $insMatch[2];
            $meta = $state['generatedTables'][$tName];
            $colListClause = $insMatch[3] ?? '';
            $rest = $insMatch[4] ?? '';

            if ($colListClause !== '') {
                $rawCols = array_map(fn($c) => trim($c, " \t\r\n`"), explode(',', $colListClause));
                $keepIdx = [];
                $keepColNames = [];
                foreach ($rawCols as $idx => $cName) {
                    if (!isset($meta['genCols'][$cName])) {
                        $keepIdx[] = $idx;
                        $keepColNames[] = $cName;
                    }
                }
                if (count($keepIdx) === count($rawCols)) {
                    return $line;
                }
                $keepMap = array_flip($keepIdx);
                $targetColsSql = '`' . implode('`,`', $keepColNames) . '`';
            } else {
                $keepMap = $meta['keepMap'];
                $targetColsSql = $meta['colList'];
            }

            $header = $insMatch[1] . " ({$targetColsSql}) VALUES";
            if (trim($rest) === '') {
                $state['streamingTable'] = $tName;
                $state['streamingKeepMap'] = $keepMap;
                $state['pendingTuple'] = '';
                return $header . $rest;
            }

            $finished = false;
            $pendingTuple = '';
            $rewrittenRest = $this->rewriteTuplesChunk($rest, $keepMap, $finished, $pendingTuple);
            if (!$finished) {
                $state['streamingTable'] = $tName;
                $state['streamingKeepMap'] = $keepMap;
                $state['pendingTuple'] = $pendingTuple;
            }
            return $header . $rewrittenRest;
        }

        return $line;
    }

    protected function flushGeneratedColumnParserState(array &$state): string
    {
        $tail = $state['pendingTuple'];
        $state['streamingTable'] = null;
        $state['streamingKeepMap'] = [];
        $state['pendingTuple'] = '';
        return $tail;
    }

    /**
     * Tulis ulang satu potongan baris VALUES (...),(...) secara streaming per tuple
     * dengan membuang nilai pada indeks kolom generated.
     */
    protected function rewriteTuplesChunk(string $chunk, array $keepLookup, bool &$finishedStatement, string &$pendingTuple): string
    {
        $buf = $pendingTuple . $chunk;
        $pendingTuple = '';
        $len = strlen($buf);
        $i = 0;
        $out = '';

        while ($i < $len) {
            while ($i < $len && ($buf[$i] === ' ' || $buf[$i] === "\t" || $buf[$i] === ',' || $buf[$i] === "\r" || $buf[$i] === "\n")) {
                $out .= $buf[$i];
                $i++;
            }
            if ($i >= $len) {
                break;
            }
            if ($buf[$i] === ';') {
                $out .= substr($buf, $i);
                $finishedStatement = true;
                break;
            }
            if ($buf[$i] !== '(') {
                if (str_ends_with(rtrim(substr($buf, $i)), ';')) {
                    $finishedStatement = true;
                }
                $out .= substr($buf, $i);
                break;
            }

            $j = $i + 1;
            $colIdx = 0;
            $keptValues = [];
            $valStart = $j;
            $inString = false;
            $parenDepth = 0;
            $tupleClosed = false;

            while ($j < $len) {
                $ch = $buf[$j];
                if ($inString) {
                    if ($ch === '\\') {
                        if ($j + 1 >= $len) {
                            break;
                        }
                        $j += 2;
                        continue;
                    }
                    if ($ch === "'") {
                        if ($j + 1 < $len && $buf[$j + 1] === "'") {
                            $j += 2;
                            continue;
                        }
                        $inString = false;
                    }
                    $j++;
                    continue;
                }

                if ($ch === "'") {
                    $inString = true;
                    $j++;
                    continue;
                }
                if ($ch === '(') {
                    $parenDepth++;
                    $j++;
                    continue;
                }
                if ($ch === ')' && $parenDepth > 0) {
                    $parenDepth--;
                    $j++;
                    continue;
                }

                if ($parenDepth === 0 && ($ch === ',' || $ch === ')')) {
                    if (isset($keepLookup[$colIdx])) {
                        $keptValues[] = substr($buf, $valStart, $j - $valStart);
                    }
                    $colIdx++;
                    $j++;
                    $valStart = $j;
                    if ($ch === ')') {
                        $tupleClosed = true;
                        break;
                    }
                    continue;
                }
                $j++;
            }

            if (!$tupleClosed) {
                $pendingTuple = substr($buf, $i);
                break;
            }

            $out .= '(' . implode(',', $keptValues) . ')';
            $i = $j;
        }

        return $out;
    }

    /**
     * Fallback restore via PHP PDO yang sudah dioptimasi (AUTOCOMMIT=0, UNIQUE_CHECKS=0, batch COMMIT).
     */
    protected function restoreDatabaseViaPhp(string $sqlFilePath, ?string $restoreId = null): void
    {
        $this->disableDebugbarAndQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::statement('SET UNIQUE_CHECKS=0;');
        DB::statement('SET AUTOCOMMIT=0;');

        $totalBytes = max(1, (int) @filesize($sqlFilePath));
        $totalText = $this->formatBytes($totalBytes);
        $lastReportedPct = 40;
        $genState = $this->newGeneratedColumnParserState();

        $handle = fopen($sqlFilePath, 'r');
        if ($handle) {
            $query = '';
            $execCount = 0;
            while (($line = fgets($handle)) !== false) {
                $trimmed = trim($line);
                if ($query === '' && $genState['streamingTable'] === null && ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*'))) {
                    continue;
                }
                $processed = $this->processSqlLineForGeneratedColumns($line, $genState);
                if ($processed === null) {
                    continue;
                }
                $query .= $processed;
                if (str_ends_with(rtrim($processed), ';')) {
                    DB::unprepared($query);
                    $query = '';
                    $execCount++;
                    if ($execCount >= 200) {
                        DB::statement('COMMIT;');
                        $execCount = 0;
                        $pos = (int) ftell($handle);
                        $pct = 40 + (int) round(($pos / $totalBytes) * 58);
                        if ($pct > $lastReportedPct) {
                            $lastReportedPct = min(98, $pct);
                            $sentText = $this->formatBytes($pos);
                            $this->writeRestoreProgress(
                                $restoreId,
                                'restoring',
                                $lastReportedPct,
                                "Memulihkan via PHP streaming: {$sentText} / {$totalText}"
                            );
                        }
                    }
                }
            }
            $tail = $this->flushGeneratedColumnParserState($genState);
            if ($tail !== '') {
                $query .= $tail;
            }
            if (trim($query) !== '') {
                DB::unprepared($query);
            }
            fclose($handle);
        }

        DB::statement('COMMIT;');
        DB::statement('SET AUTOCOMMIT=1;');
        DB::statement('SET UNIQUE_CHECKS=1;');
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Export data per-menu (Modular JSON Export dengan Memory Optimization)
     */
    public function exportModuleData(string $module)
    {
        try {
            $this->disableDebugbarAndQueryLog();
            @ini_set('memory_limit', '1024M');

            $tablesMap = [
                'sub_assy' => ['sub_assy_checksheets'],
                'in_process' => ['in_process_checksheets'],
                'cross_cut' => ['cross_cut_checksheets', 'cross_cut_painting_checksheets'],
                'painting' => ['painting_checksheets'],
                'plating' => ['plating_checksheets', 'plating_cabut_records', 'plating_cabut_splits', 'plating_pasang_records'],
                'double_tape' => ['double_tape_checksheets'],
                'first_piece' => ['first_piece_approvals'],
                'sortir' => ['sortir_checksheets'],
                'durability' => ['durability_thickness_reports', 'standard_performance_tests'],
                'incoming' => ['incoming_parts', 'incoming_materials', 'incoming_sub_parts', 'incoming_chemicals', 'incoming_exports', 'incoming_part_arrivals', 'incoming_part_arrival_logs'],
                'items' => ['items', 'categories', 'categories_new', 'item_customers'],
                'categories' => ['categories', 'categories_new'],
                'kakotora' => ['kakotoras', 'kakotora_problems'],
                'calibration' => ['calibration_tools', 'calibration_verifications', 'calibration_tool_logs', 'calibration_tool_schedules', 'verification_tools', 'verification_verifications', 'verification_tool_logs', 'verification_schedules'],
                'customer_claims' => ['customer_claims', 'customer_claim_records'],
                'settings_system' => ['general_settings', 'app_menus', 'next_processes', 'checksheet_configs', 'machine_statuses', 'monthly_reports', 'production_reports', 'plants'],
                'users' => ['users', 'user_permissions', 'role_permissions', 'activity_logs', 'notifications'],
            ];

            if ($module === 'all') {
                $tables = DB::select('SHOW TABLES');
                $dbNameKey = 'Tables_in_' . DB::getDatabaseName();
                $allTables = [];
                $excludeSystemTables = ['cache', 'cache_locks', 'migrations', 'sessions', 'failed_jobs', 'jobs', 'job_batches'];
                foreach ($tables as $tObj) {
                    $tName = $tObj->$dbNameKey ?? current((array)$tObj);
                    if (!in_array($tName, $excludeSystemTables)) {
                        $allTables[] = $tName;
                    }
                }
                $tablesMap['all'] = $allTables;
            }

            if (!isset($tablesMap[$module])) {
                return response()->json(['status' => 'error', 'message' => 'Modul tidak valid.'], 400);
            }

            $filename = 'module_' . $module . '_' . date('Y-m-d_H-i-s') . '.json';
            $relativeFilePath = $this->backupDir . '/' . $filename;
            $fullPath = Storage::disk('local')->path($relativeFilePath);

            $this->generateModuleDumpToFile($module, $fullPath, $tablesMap);

            return Storage::disk('local')->download($relativeFilePath);
        } catch (\Throwable $e) {
            Log::error('Export Module Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal export data modul: ' . $e->getMessage());
        }
    }

    /**
     * Helper untuk generate module JSON backup ke disk file.
     */
    protected function generateModuleDumpToFile(string $module, string $fullPath, array $tablesMap): void
    {
        $handle = fopen($fullPath, 'w');
        if (!$handle) {
            throw new \Exception("Gagal membuat file backup modul di lokasi disk: " . $fullPath);
        }

        fwrite($handle, "{\n");
        fwrite($handle, "  \"module\": " . json_encode($module) . ",\n");
        fwrite($handle, "  \"exported_at\": " . json_encode(date('Y-m-d H:i:s')) . ",\n");
        fwrite($handle, "  \"exported_by\": " . json_encode(Auth::user()->username ?? 'admin') . ",\n");
        fwrite($handle, "  \"tables\": {\n");

        $tableList = $tablesMap[$module];
        $validTables = [];
        foreach ($tableList as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                $validTables[] = $t;
            }
        }

        $totalTables = count($validTables);
        foreach ($validTables as $tIdx => $table) {
            fwrite($handle, "    " . json_encode($table) . ": [\n");
            $first = true;
            foreach (DB::table($table)->cursor() as $row) {
                if (!$first) {
                    fwrite($handle, ",\n");
                }
                fwrite($handle, "      " . json_encode((array) $row, JSON_UNESCAPED_UNICODE));
                $first = false;
            }
            fwrite($handle, "\n    ]" . ($tIdx < $totalTables - 1 ? "," : "") . "\n");
        }

        fwrite($handle, "  }\n");
        fwrite($handle, "}\n");
        fclose($handle);
    }

    /**
     * Import data per-menu (Modular JSON Import dengan transaksi aman)
     */
    public function importModuleData(Request $request)
    {
        $request->validate([
            'module_file' => 'required|file|mimes:json,txt|max:51200', // max 50MB
        ]);

        try {
            $this->disableDebugbarAndQueryLog();
            @ini_set('memory_limit', '2048M');
            @set_time_limit(0);

            $file = $request->file('module_file');
            $content = file_get_contents($file->getRealPath());
            $data = json_decode($content, true);

            if (!$data || !isset($data['module']) || !isset($data['tables'])) {
                return response()->json(['status' => 'error', 'message' => 'Format file JSON modul tidak valid.'], 422);
            }

            DB::beginTransaction();
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            $importedCount = 0;
            foreach ($data['tables'] as $table => $rows) {
                if (DB::getSchemaBuilder()->hasTable($table)) {
                    foreach (array_chunk($rows, 100) as $chunk) {
                        foreach ($chunk as $row) {
                            $rowArray = (array) $row;
                            if (isset($rowArray['id'])) {
                                DB::table($table)->updateOrInsert(
                                    ['id' => $rowArray['id']],
                                    $rowArray
                                );
                            } else {
                                DB::table($table)->insert($rowArray);
                            }
                            $importedCount++;
                        }
                    }
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Berhasil memulihkan ' . $importedCount . ' record data untuk modul [' . strtoupper($data['module']) . '].'
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            Log::error('Import Module Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengimpor data modul: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Utility dump database langsung ke file disk.
     * Prioritas native `mysqldump` (20-50x lebih cepat untuk DB > 100 MB), fallback ke PHP cursor streaming.
     */
    protected function generateDatabaseDumpToFile(string $fullPath): void
    {
        @ini_set('memory_limit', '2048M');
        @set_time_limit(0);
        DB::disableQueryLog();

        // 1. Coba dump super cepat via native mysqldump CLI
        $mysqldumpBin = $this->resolveMysqlBinary('mysqldump');
        if ($mysqldumpBin && function_exists('proc_open')) {
            $conn = config('database.connections.' . config('database.default'));
            $host = (string) ($conn['host'] ?? '127.0.0.1');
            $port = (string) ($conn['port'] ?? '3306');
            $user = (string) ($conn['username'] ?? 'root');
            $pass = (string) ($conn['password'] ?? '');
            $db   = (string) ($conn['database'] ?? '');

            $cmd = sprintf(
                '%s --host=%s --port=%s --user=%s --single-transaction --quick --skip-lock-tables --default-character-set=utf8mb4 --result-file=%s %s',
                escapeshellarg($mysqldumpBin),
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($user),
                escapeshellarg($fullPath),
                escapeshellarg($db)
            );

            $env = array_filter(array_merge($_ENV, $_SERVER), fn($v) => is_scalar($v));
            if ($pass !== '') {
                $env['MYSQL_PWD'] = $pass;
            }

            $proc = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
            if (is_resource($proc)) {
                fclose($pipes[0]);
                stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                $stderr = trim((string) stream_get_contents($pipes[2]));
                fclose($pipes[2]);
                $exitCode = proc_close($proc);

                if ($exitCode === 0 && is_file($fullPath) && filesize($fullPath) > 0) {
                    return;
                }
                Log::warning('Native mysqldump failed (fallback ke PHP dump): ' . $stderr);
            }
        }

        // 2. Fallback: PHP cursor streaming
        $handle = fopen($fullPath, 'w');
        if (!$handle) {
            throw new \Exception("Gagal membuat file backup di lokasi disk: " . $fullPath);
        }

        fwrite($handle, "-- Backup Database QC Project\n");
        fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "-- Database: " . DB::getDatabaseName() . "\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = DB::select('SHOW TABLES');
        $dbNameKey = 'Tables_in_' . DB::getDatabaseName();

        foreach ($tables as $tableObj) {
            $tableName = $tableObj->$dbNameKey ?? current((array)$tableObj);

            $createTableStmt = DB::select("SHOW CREATE TABLE `{$tableName}`");
            $createSql = $createTableStmt[0]->{'Create Table'} ?? '';

            fwrite($handle, "-- Table structure for `{$tableName}`\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
            fwrite($handle, $createSql . ";\n\n");

            fwrite($handle, "-- Data dumping for `{$tableName}`\n");

            // Kecualikan generated columns agar tidak memicu MySQL Error 3105 saat restore
            $columnsInfo = DB::select("SHOW COLUMNS FROM `{$tableName}`");
            $insertCols = [];
            foreach ($columnsInfo as $colInfo) {
                $extra = strtoupper((string) ($colInfo->Extra ?? ''));
                if (!str_contains($extra, 'GENERATED')) {
                    $insertCols[] = $colInfo->Field;
                }
            }

            if (empty($insertCols)) {
                fwrite($handle, "\n");
                continue;
            }

            $colListSql = '`' . implode('`,`', $insertCols) . '`';
            $pdo = DB::connection()->getPdo();
            $batch = [];
            $batchCount = 0;

            foreach (DB::table($tableName)->select($insertCols)->cursor() as $row) {
                $rowArr = (array) $row;
                $rowVals = [];
                foreach ($insertCols as $colName) {
                    $val = $rowArr[$colName] ?? null;
                    if (is_null($val)) {
                        $rowVals[] = 'NULL';
                    } else {
                        $rowVals[] = $pdo->quote($val);
                    }
                }
                $batch[] = '(' . implode(',', $rowVals) . ')';
                $batchCount++;

                if ($batchCount >= 200) {
                    fwrite($handle, "INSERT INTO `{$tableName}` ({$colListSql}) VALUES " . implode(',', $batch) . ";\n");
                    $batch = [];
                    $batchCount = 0;
                }
            }

            if ($batchCount > 0) {
                fwrite($handle, "INSERT INTO `{$tableName}` ({$colListSql}) VALUES " . implode(',', $batch) . ";\n");
            }

            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    protected function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
