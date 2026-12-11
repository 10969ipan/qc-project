<?php

namespace App\Http\Controllers;

use App\Helpers\AppMenu;
use App\Models\CalibrationTool;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    /**
     * Get recent notifications for the dropdown
     */
    public function index(Request $request)
    {
        // Release session lock immediately for read-only AJAX endpoint to prevent request blocking / 11s pending
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $user = auth()->user();
        $role = $user->role ?? '';
        $offset = max(0, (int) $request->input('offset', 0));
        $limit = min(50, max(1, (int) $request->input('limit', 20)));

        $notifications = collect();
        $unreadCount = 0;
        $cursorOffset = $offset;
        $remainingLimit = $limit;

        $totalPlantId = \App\Models\Plant::where('code', 'total')->value('id');
        $userPlantCode = $user && $user->plant ? strtolower($user->plant->code) : '';
        $isTotalPlantUser = !$user || empty($user->plant_id) || $user->plant_id === $totalPlantId;

        // 1. Notifikasi Penolakan (hanya rejection_alert / master_item_rejected milik user, tidak menyertakan temuan NG checksheet)
        if ($user) {
            $personalQuery = Notification::where('user_id', $user->id)
                ->whereIn('type', ['rejection_alert', 'master_item_rejected'])
                ->unread();

            $personalTotal = (clone $personalQuery)->count();
            $unreadCount += $personalTotal;

            if ($remainingLimit > 0 && $cursorOffset < $personalTotal) {
                $personalItems = $personalQuery->latest('created_at')
                    ->skip($cursorOffset)
                    ->take($remainingLimit)
                    ->get()
                    ->map(function ($n) {
                        $data = is_array($n->data) ? $n->data : [];
                        $cleanTitle = str_replace(
                            ['Laporan Ditolak:', 'Master Item Ditolak:'],
                            ['Rejected Report:', 'Rejected Master Item:'],
                            (string) $n->title
                        );
                        $cleanMessage = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $n->message))));

                        return (object) [
                            'id' => $n->id,
                            'type' => $n->type ?: 'rejection_alert',
                            'title' => $cleanTitle,
                            'message' => $cleanMessage,
                            'checksheet_type' => $data['checksheet_type'] ?? null,
                            'rejected_by' => $data['rejected_by'] ?? null,
                            'requester_name' => $data['rejected_by'] ?? 'QC System',
                            'requester_role' => strtoupper((string) ($data['checksheet_type'] ?? ($n->type === 'rejection_alert' ? 'REJECTED CHECKSHEET' : 'REJECTED'))),
                            'is_read' => (bool) $n->is_read,
                            'created_at' => $n->created_at,
                            'data' => $data,
                        ];
                    });

                $notifications = $notifications->concat($personalItems);
                $remainingLimit -= $personalItems->count();
            }
            $cursorOffset = max(0, $cursorOffset - $personalTotal);
        }

        // 2. Approval Master Data Item untuk Approver
        if ($user && $user->canApproveMasterItem()) {
            $pendingQuery = \App\Models\Item::withoutGlobalScope('plant')
                ->with(['plant', 'category', 'requester'])
                ->where('approval_status', 'pending');

            $isCrossPlantApprover = in_array($role, ['admin', 'asst_manager', 'asst_manager_qc']);

            if (!$isCrossPlantApprover && !$isTotalPlantUser) {
                $pendingQuery->where('plant_id', $user->plant_id);
            }

            if (in_array($role, ['supervisor', 'supervisor_qc'])) {
                $pendingQuery->whereNull('spv_approved_at');
            } elseif (in_array($role, ['asst_manager', 'asst_manager_qc'])) {
                // Wajib SPV approve dulu baru muncul di notifikasi antrean Asst Manager
                $pendingQuery->whereNotNull('spv_approved_at')
                    ->whereNull('asst_mgr_approved_at');
            }

            $masterTotal = (clone $pendingQuery)->count();
            $unreadCount += $masterTotal;

            if ($remainingLimit > 0 && $cursorOffset < $masterTotal) {
                $pendingItems = $pendingQuery->latest('updated_at')
                    ->skip($cursorOffset)
                    ->take($remainingLimit)
                    ->get();

                $masterNotifications = $pendingItems->map(function ($item) {
                    $plantName = optional($item->plant)->name ?? 'Plant';
                    $plantCode = optional($item->plant)->code ?: 'total';
                    $isNew = empty($item->pending_changes);
                    $title = ($isNew ? 'New Master Item: ' : 'Item Update: ') . $item->name;
                    $requester = $item->requester;
                    $requesterName = optional($requester)->name ?? 'Staff';
                    $requesterRole = optional($requester)->role_display_name ?? strtoupper(optional($requester)->role ?? 'STAFF');
                    $categoryName = optional($item->category)->name;

                    $detailParts = ["Pending approval at Plant {$plantName}"];
                    if (!empty($item->part_number)) {
                        $detailParts[] = "Part No: {$item->part_number}";
                    }
                    if (!empty($categoryName)) {
                        $detailParts[] = "Category: {$categoryName}";
                    }
                    $message = implode(' • ', $detailParts);

                    return (object)[
                        'id' => $item->id,
                        'type' => 'master_item_approval',
                        'title' => $title,
                        'message' => $message,
                        'plant_name' => $plantName,
                        'part_number' => $item->part_number,
                        'category_name' => $categoryName,
                        'requester_name' => $requesterName,
                        'requester_role' => $requesterRole,
                        'is_read' => false,
                        'created_at' => $item->updated_at ?? $item->created_at,
                        'data' => [
                            'url' => route('admin.items.index', [
                                'plant' => $plantCode,
                                'approval_status' => 'pending',
                                'f_item_id' => $item->id,
                                'item_id' => $item->id
                            ]),
                            'item_id' => $item->id,
                            'is_pending_approval' => true
                        ]
                    ];
                });

                $notifications = $notifications->concat($masterNotifications);
                $remainingLimit -= $masterNotifications->count();
            }
            $cursorOffset = max(0, $cursorOffset - $masterTotal);
        }

        // 3. Temuan NG Leveling Audit (open / waiting_verify) — khusus Karu s/d SPV QC yang melakukan verifikasi perbaikan
        $levelingVerifierRoles = [
            'leader', 'karu_qc', 'karu_prod',
            'kashift', 'kashift_qc', 'kashift_plating',
            'supervisor', 'supervisor_qc', 'supervisor_plating',
        ];
        if ($user && in_array($role, $levelingVerifierRoles, true)) {
            $allLevelingNg = Cache::remember('notifications_leveling_ng_v1', 300, function () {
                return \Illuminate\Support\Facades\DB::table('leveling_audit_results as r')
                    ->join('leveling_audits as a', 'a.id', '=', 'r.audit_id')
                    ->leftJoin('users as insp', 'insp.id', '=', 'a.inspector_id')
                    ->leftJoin('plants as p', 'p.code', '=', 'a.plant_code')
                    ->select([
                        'r.id',
                        'r.audit_id',
                        'r.prinsip',
                        'r.level',
                        'r.point_check',
                        'r.ng_status',
                        'r.updated_at',
                        'a.plant_code',
                        'a.audit_date',
                        'a.inspector_id',
                        'a.bagian',
                        'a.part_name',
                        'a.part_number',
                        'insp.name as inspector_name',
                        'p.name as plant_name',
                    ])
                    ->where('r.result', 'NG')
                    ->whereIn('r.ng_status', ['open', 'waiting_verify'])
                    ->orderByRaw("FIELD(r.ng_status, 'waiting_verify', 'open')")
                    ->orderByDesc('r.updated_at')
                    ->limit(200)
                    ->get()
                    ->map(function ($row) {
                        $plantCode = strtolower((string) ($row->plant_code ?: 'karawang'));
                        $plantName = $row->plant_name ?: ucfirst($plantCode);
                        $isWaiting = $row->ng_status === 'waiting_verify';
                        $statusLabel = $isWaiting ? 'Waiting Verification' : 'Open (Not Yet Fixed)';
                        $auditDateStr = $row->audit_date
                            ? \Carbon\Carbon::parse((string) $row->audit_date)->format('d/m/Y')
                            : '-';

                        return [
                            'id' => 'lvl_ng_' . $row->id,
                            'plant_code' => $plantCode,
                            'type' => 'leveling_ng',
                            'ng_status' => $row->ng_status,
                            'status_label' => $statusLabel,
                            'title' => 'Leveling NG Finding: ' . ($row->point_check ?: $row->prinsip),
                            'message' => "{$statusLabel} • Audit {$auditDateStr} at Plant {$plantName}",
                            'plant_name' => $plantName,
                            'bagian' => $row->bagian,
                            'part_name' => $row->part_name,
                            'audit_date' => $auditDateStr,
                            'requester_name' => $row->inspector_name ?: 'Inspector',
                            'requester_role' => $isWaiting ? 'WAITING VERIFY' : 'OPEN NG',
                            'is_read' => false,
                            'created_at' => $row->updated_at
                                ? \Carbon\Carbon::parse((string) $row->updated_at)->toIso8601String()
                                : now()->toIso8601String(),
                            'data' => [
                                'url' => route('checksheet.leveling_inspector.index', [
                                    'plant' => $plantCode,
                                    'inspector_id' => $row->inspector_id,
                                    'audit_id' => $row->audit_id,
                                ]),
                                'audit_id' => $row->audit_id,
                                'is_pending_approval' => true,
                            ],
                        ];
                    });
            });

            $filteredLevelingNg = $allLevelingNg->filter(function ($item) use ($isTotalPlantUser, $userPlantCode) {
                if ($isTotalPlantUser || $userPlantCode === '') {
                    return true;
                }
                return ($item['plant_code'] ?? '') === $userPlantCode;
            })->values();

            $levelingTotal = $filteredLevelingNg->count();
            $unreadCount += $levelingTotal;

            if ($remainingLimit > 0 && $cursorOffset < $levelingTotal) {
                $levelingItems = $filteredLevelingNg->slice($cursorOffset, $remainingLimit)->map(function ($item) {
                    unset($item['plant_code']);
                    return (object) $item;
                })->values();

                $notifications = $notifications->concat($levelingItems);
                $remainingLimit -= $levelingItems->count();
            }
            $cursorOffset = max(0, $cursorOffset - $levelingTotal);
        }

        // 4. Kalibrasi: Alat Mendekati Jadwal Verifikasi (status_kalibrasi === 'due_soon')
        // Hanya untuk role/user yang memiliki akses ke menu Kalibrasi
        if ($user && AppMenu::hasAnyRoutePermission(['calibration.tools.index', 'calibration.schedule.index', 'calibration.verifications.index'], 'view', $user)) {
            $allDueSoon = Cache::remember('notifications_calibration_due_soon_v2', 300, function () {
                $today = now()->startOfDay();
                $tools = CalibrationTool::withoutGlobalScope('plant')
                    ->select(['id', 'plant_id', 'name_alat', 'serial_number', 'bagian', 'jenis_kalibrasi', 'frekuensi_kalibrasi', 'schedule_planning', 'status'])
                    ->with([
                        'plant:id,name,code',
                        'latestVerification',
                        'schedules:id,tool_id,schedule_date',
                        'verifications:id,tool_id,tanggal_verifikasi',
                        'pendingLogs:id,calibration_tool_id,judgment_status',
                    ])
                    ->whereRaw('UPPER(jenis_kalibrasi) = ?', ['INTERNAL'])
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', '!=', 'BROKEN');
                    })
                    ->get();

                return $tools->map(function ($tool) use ($today) {
                    if ($tool->pendingLogs->isNotEmpty()) {
                        return null;
                    }

                    // Hitung next_calibration_date dari relasi yang sudah di-eager-load (0 query tambahan)
                    $next = null;
                    $latest = $tool->latestVerification;
                    if ($latest && $latest->tanggal_verifikasi) {
                        if ($latest->next_kalibrasi) {
                            $next = \Carbon\Carbon::parse((string) $latest->next_kalibrasi)->startOfDay();
                        } elseif ($tool->frekuensi_kalibrasi) {
                            $vDate = \Carbon\Carbon::parse((string) $latest->tanggal_verifikasi)->startOfDay();
                            $freq = strtolower($tool->frekuensi_kalibrasi);
                            $nVDate = clone $vDate;
                            if (strpos($freq, 'bulan') !== false) {
                                $val = (int) filter_var($freq, FILTER_SANITIZE_NUMBER_INT);
                                $nVDate->addMonths($val ?: 6);
                            } elseif (strpos($freq, 'tahun') !== false) {
                                $val = (int) filter_var($freq, FILTER_SANITIZE_NUMBER_INT);
                                $nVDate->addYears($val ?: 1);
                            } else {
                                $nVDate->addMonths(12);
                            }
                            $next = $nVDate;
                        }
                    }

                    if (!$next) {
                        $nextSch = $tool->schedules
                            ->filter(fn ($s) => $s->schedule_date && $s->schedule_date->gte($today))
                            ->sortBy('schedule_date')
                            ->first();
                        if ($nextSch) {
                            $next = \Carbon\Carbon::parse((string) $nextSch->schedule_date)->startOfDay();
                        } else {
                            $lastSch = $tool->schedules->sortByDesc('schedule_date')->first();
                            if ($lastSch && $lastSch->schedule_date) {
                                $next = \Carbon\Carbon::parse((string) $lastSch->schedule_date)->startOfDay();
                            } elseif ($tool->schedule_planning) {
                                $next = \Carbon\Carbon::parse((string) $tool->schedule_planning)->startOfDay();
                            }
                        }
                    }

                    if (!$next || $today->gt($next)) {
                        return null;
                    }

                    $monthStart = $next->copy()->startOfMonth();
                    $hasValidVerif = $tool->verifications->contains(function ($v) use ($monthStart) {
                        return $v->tanggal_verifikasi && \Carbon\Carbon::parse((string) $v->tanggal_verifikasi)->gte($monthStart);
                    });
                    if ($hasValidVerif) {
                        return null;
                    }

                    $daysToNext = $today->diffInDays($next, false);
                    if ($daysToNext < 0 || $daysToNext >= 7) {
                        return null;
                    }

                    $plantName = optional($tool->plant)->name ?? 'Plant';
                    $plantCode = optional($tool->plant)->code ?: 'jakarta';
                    $targetDateStr = $next->format('d/m/Y');

                    return [
                        'id' => 'cal_' . $tool->id,
                        'plant_id' => $tool->plant_id,
                        'type' => 'calibration_due_soon',
                        'title' => 'Upcoming Verification Due: ' . $tool->name_alat,
                        'message' => "Calibration due {$targetDateStr} at Plant {$plantName}",
                        'plant_name' => $plantName,
                        'serial_number' => $tool->serial_number,
                        'bagian' => $tool->bagian,
                        'target_date' => $targetDateStr,
                        'requester_name' => 'Calibration Schedule',
                        'requester_role' => strtoupper($plantName),
                        'is_read' => false,
                        'created_at' => $next->toIso8601String(),
                        'data' => [
                            'url' => route('calibration.tools.index', [
                                'plant' => $plantCode,
                                'tool_id' => $tool->id,
                            ]),
                            'tool_id' => $tool->id,
                            'is_pending_approval' => true,
                        ],
                    ];
                })->filter()->values();
            });

            $isCrossPlant = in_array($role, ['admin', 'asst_manager', 'asst_manager_qc']);

            $filteredDueSoon = $allDueSoon->filter(function ($item) use ($isCrossPlant, $user, $isTotalPlantUser) {
                if ($isCrossPlant || $isTotalPlantUser) {
                    return true;
                }
                return (string) ($item['plant_id'] ?? '') === (string) $user->plant_id;
            })->values();

            $calTotal = $filteredDueSoon->count();
            $unreadCount += $calTotal;

            if ($remainingLimit > 0 && $cursorOffset < $calTotal) {
                $calNotifications = $filteredDueSoon->slice($cursorOffset, $remainingLimit)->map(function ($item) {
                    unset($item['plant_id']);
                    return (object) $item;
                })->values();

                $notifications = $notifications->concat($calNotifications);
            }
        }

        $notifications = $notifications->values();
        $nextOffset = $offset + $notifications->count();
        $hasMore = $nextOffset < $unreadCount;

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'has_more' => $hasMore,
            'next_offset' => $nextOffset,
            'remaining_count' => max(0, $unreadCount - $nextOffset),
        ]);
    }

    /**
     * Mark a notification as read.
     * Deletes all notifications for the current user related to the same checksheet,
     * so sibling notifications (same checksheet) are also cleared for this user only.
     */
    public function markAsRead($id)
    {
        $user = auth()->user();

        if (is_string($id) && (str_starts_with($id, 'cal_') || str_starts_with($id, 'lvl_ng_'))) {
            return response()->json(['success' => true]);
        }

        // 1. Cek apakah ini ID dari Master Data Item (Approval Pending)
        $item = \App\Models\Item::withoutGlobalScope('plant')->find($id);
        if ($item) {
            // Notifikasi master item approval tidak dimark-as-read lewat klik;
            // Notifikasi ini hanya akan hilang jika item sudah resmi disetujui (approved) atau ditolak (rejected)
            return response()->json(['success' => true]);
        }

        // 2. Notifikasi reguler dari tabel notifications
        $notification = Notification::find($id);
        if (!$notification) {
            return response()->json(['success' => false], 404);
        }

        $data = $notification->data ?? [];

        // Delete all notifications for THIS user related to the same checksheet
        if (!empty($data['checksheet_id']) && !empty($data['checksheet_type'])) {
            Notification::where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)->orWhereNull('user_id');
                })
                ->whereRaw("JSON_EXTRACT(data, '$.checksheet_id') = ?", [$data['checksheet_id']])
                ->whereRaw("JSON_EXTRACT(data, '$.checksheet_type') = ?", [$data['checksheet_type']])
                ->delete();
        } else {
            // Fallback: just delete this single notification
            $notification->delete();
        }

        Cache::forget("unread_rejections_{$user->id}");

        return response()->json(['success' => true]);
    }

    /**
     * Mark all as read
     */
    public function markAllAsRead()
    {
        $user = auth()->user();
        Notification::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereNull('user_id');
        })
            ->unread()
            ->update(['is_read' => true]);

        Cache::forget("unread_rejections_{$user->id}");

        // Catatan: Item master data yang statusnya pending approval tidak dimark-read
        // Notifikasi approval bersifat persisten dan hanya hilang jika item telah di-approve/reject.

        return response()->json(['success' => true]);
    }

    /**
     * Clear all notifications (delete permanently)
     */
    public function clearAll()
    {
        $user = auth()->user();

        // Delete all notifications visible to this user (personal + global)
        Notification::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhereNull('user_id');
        })->delete();

        Cache::forget("unread_rejections_{$user->id}");

        // Catatan: Notifikasi master data pending approval tidak terhapus oleh clearAll,
        // karena item fisik di tabel items masih berstatus pending dan membutuhkan approval nyata.

        return response()->json(['success' => true, 'message' => 'All notifications cleared successfully']);
    }
}
