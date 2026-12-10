<?php

namespace App\Http\Controllers;

use App\Models\CalibrationTool;
use App\Models\CalibrationToolLog;
use App\Models\CalibrationVerification;
use App\Models\Plant;
use App\Models\GeneralSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Helpers\ActivityLogger;
// use SimpleSoftwareIO\QrCode\Facades\QrCode; // Temporarily disabled - install library first
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use setasign\Fpdi\Fpdi;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;

class CalibrationController extends Controller
{
    public function scheduleIndex(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        $year = $request->input('year', date('Y'));
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = CalibrationTool::where('plant_id', $plant->id);

        // Relationships loading
        $query->with([
            'verifications' => function ($q) use ($year, $startDate, $endDate, $request) {
                // If a specific tool is requested, we might want to see more context, 
                // but for the schedule year-view, we usually only need that year's data.
                // However, we must handle 'all' year case.
                if ($year !== 'all') {
                    $q->whereYear('tanggal_verifikasi', $year);
                }
                
                // Only apply date range if not specifically looking for one tool OR if dates are explicitly provided
                if ($startDate)
                    $q->whereDate('tanggal_verifikasi', '>=', $startDate);
                if ($endDate)
                    $q->whereDate('tanggal_verifikasi', '<=', $endDate);
            },
            'schedules' => function ($q) use ($year, $startDate, $endDate, $request) {
                if ($year !== 'all') {
                    $q->whereYear('schedule_date', $year);
                }
                if ($startDate)
                    $q->whereDate('schedule_date', '>=', $startDate);
                if ($endDate)
                    $q->whereDate('schedule_date', '<=', $endDate);
            },
            'latestVerification'
        ]);

        // Filter by tool_id if provided (highest priority) - Bypass all other filters
        if ($request->filled('tool_id')) {
            $query->where('id', $request->tool_id);
        } else {
            // APPLY GENERAL LIST FILTERS ONLY IF NOT LOOKING FOR A SPECIFIC TOOL
            
            // 1. Status & Pending Logs
            $query->where('status', '!=', 'BROKEN')
                  ->whereDoesntHave('pendingLogs');

            // 2. Year Activity Filter
            if ($year !== 'all') {
                $query->where(function ($q) use ($year) {
                    $q->whereHas('schedules', function ($sq) use ($year) {
                        $sq->whereYear('schedule_date', $year);
                    })
                    ->orWhereHas('verifications', function ($vq) use ($year) {
                        $vq->whereYear('tanggal_verifikasi', $year);
                    })
                    ->orWhereYear('schedule_planning', $year);
                });
            }

            // 3. Date Range Filter
            if ($startDate || $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereHas('schedules', function ($sq) use ($startDate, $endDate) {
                        if ($startDate) $sq->whereDate('schedule_date', '>=', $startDate);
                        if ($endDate) $sq->whereDate('schedule_date', '<=', $endDate);
                    })
                    ->orWhere(function ($lq) use ($startDate, $endDate) {
                        if ($startDate) $lq->whereDate('schedule_planning', '>=', $startDate);
                        if ($endDate) $lq->whereDate('schedule_planning', '<=', $endDate);
                    });
                });
            }

            // 4. Frequency Filter
            if ($request->filled('frequency')) {
                if ($request->frequency === '1_year') {
                    $query->where('frekuensi_kalibrasi', 'LIKE', '%1 TAHUN%')
                        ->orWhere('frekuensi_kalibrasi', 'LIKE', '%1 YEAR%');
                } elseif ($request->frequency === 'more_than_1_year') {
                    $query->where(function ($q) {
                        $q->where('frekuensi_kalibrasi', 'REGEXP', '[2-9] TAHUN|[2-9] YEAR|TAHUN|YEAR')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 TAHUN%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 YEAR%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%BULAN%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%MONTH%');
                    });
                }
            }

            // 5. Search
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('bagian', 'LIKE', "%{$search}%")
                        ->orWhere('name_alat', 'LIKE', "%{$search}%")
                        ->orWhere('serial_number', 'LIKE', "%{$search}%");
                });
            }

            // 6. Type Filter
            if ($request->filled('jenis_kalibrasi')) {
                $query->where('jenis_kalibrasi', $request->jenis_kalibrasi);
            }
        }

        $tools = $query->get();

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plant ? $plant->id : null);
        $tools = $tools->filter(function ($t) use ($hiddenToolIds, $hideOverdueTools) {
            if (in_array($t->id, $hiddenToolIds)) return false;
            if ($hideOverdueTools == '1' && $t->status_kalibrasi === 'overdue') return false;
            return true;
        });

        return view('calibration.schedule.index', compact('tools', 'plantCode', 'year'));
    }

    public function schedulePdf(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $year = $request->input('year', date('Y'));

        $tools = $this->getScheduleData($request, $plant, $year);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('calibration.schedule.pdf', compact('tools', 'plantCode', 'year', 'plant'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Schedule_Kalibrasi_' . $year . '_' . $plantCode . '.pdf');
    }

    public function schedulePrint(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $year = $request->input('year', date('Y'));

        $tools = $this->getScheduleData($request, $plant, $year);

        return view('calibration.schedule.print', compact('tools', 'plantCode', 'year', 'plant'));
    }

    private function getScheduleData(Request $request, $plant, $year)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = CalibrationTool::where('plant_id', $plant->id);

        $query->with([
            'verifications' => function ($q) use ($year, $startDate, $endDate) {
                if ($year !== 'all') $q->whereYear('tanggal_verifikasi', $year);
                if ($startDate) $q->whereDate('tanggal_verifikasi', '>=', $startDate);
                if ($endDate) $q->whereDate('tanggal_verifikasi', '<=', $endDate);
            },
            'schedules' => function ($q) use ($year, $startDate, $endDate) {
                if ($year !== 'all') $q->whereYear('schedule_date', $year);
                if ($startDate) $q->whereDate('schedule_date', '>=', $startDate);
                if ($endDate) $q->whereDate('schedule_date', '<=', $endDate);
            },
            'latestVerification'
        ]);

        if ($request->filled('tool_id')) {
            $query->where('id', $request->tool_id);
        } else {
            $query->where('status', '!=', 'BROKEN')->whereDoesntHave('pendingLogs');
            
            if ($year !== 'all') {
                $query->where(function ($q) use ($year) {
                    $q->whereHas('schedules', function ($sq) use ($year) {
                        $sq->whereYear('schedule_date', $year);
                    })
                    ->orWhereHas('verifications', function ($vq) use ($year) {
                        $vq->whereYear('tanggal_verifikasi', $year);
                    })
                    ->orWhereYear('schedule_planning', $year);
                });
            }

            if ($startDate || $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereHas('schedules', function ($sq) use ($startDate, $endDate) {
                        if ($startDate) $sq->whereDate('schedule_date', '>=', $startDate);
                        if ($endDate) $sq->whereDate('schedule_date', '<=', $endDate);
                    })
                    ->orWhere(function ($lq) use ($startDate, $endDate) {
                        if ($startDate) $lq->whereDate('schedule_planning', '>=', $startDate);
                        if ($endDate) $lq->whereDate('schedule_planning', '<=', $endDate);
                    });
                });
            }

            if ($request->filled('frequency')) {
                if ($request->frequency === '1_year') {
                    $query->where('frekuensi_kalibrasi', 'LIKE', '%1 TAHUN%')->orWhere('frekuensi_kalibrasi', 'LIKE', '%1 YEAR%');
                } elseif ($request->frequency === 'more_than_1_year') {
                    $query->where(function ($q) {
                        $q->where('frekuensi_kalibrasi', 'REGEXP', '[2-9] TAHUN|[2-9] YEAR|TAHUN|YEAR')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 TAHUN%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 YEAR%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%BULAN%')
                            ->where('frekuensi_kalibrasi', 'NOT LIKE', '%MONTH%');
                    });
                }
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('bagian', 'LIKE', "%{$search}%")
                        ->orWhere('name_alat', 'LIKE', "%{$search}%")
                        ->orWhere('serial_number', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('jenis_kalibrasi')) {
                $query->where('jenis_kalibrasi', $request->jenis_kalibrasi);
            }
        }

        $tools = $query->get();

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plant ? $plant->id : null);
        $tools = $tools->filter(function ($t) use ($hiddenToolIds, $hideOverdueTools) {
            if (in_array($t->id, $hiddenToolIds)) return false;
            if ($hideOverdueTools == '1' && $t->status_kalibrasi === 'overdue') return false;
            return true;
        });

        return $tools;
    }

    public function toolsIndex(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        $year = $request->input('year', 'all');

        // Fetch dynamic years for filter from verification results for this plant
        $availableYears = CalibrationVerification::whereHas('tool', function ($q) use ($plant) {
            $q->where('plant_id', $plant->id);
        })
            ->whereNotNull('tanggal_verifikasi')
            ->selectRaw('YEAR(tanggal_verifikasi) as year')
            ->distinct()
            ->pluck('year')
            ->toArray();

        // Always include current year and requested year in dropdown
        $currentYear = date('Y');
        $availableYears = array_unique(array_merge($availableYears, [$currentYear]));
        if ($year !== 'all') {
            $availableYears[] = (int) $year;
        }
        $availableYears = array_unique($availableYears);
        sort($availableYears);

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plant ? $plant->id : null);

        $query = $this->getToolsQuery($request, $plant, $year);
        $tools = $query->get();

        // Apply Status Filter via Collection for 100% consistency with Model logic
        if ($request->filled('status_kalibrasi')) {
            $statusFilter = $request->status_kalibrasi;
            $tools = $tools->filter(function($t) use ($statusFilter) {
                if ($statusFilter === 'calibrated') return in_array($t->status_kalibrasi, ['calibrated', 'due_soon']);
                return $t->status_kalibrasi === $statusFilter;
            });
        }

        // Apply Non-Admin Hidden Tools Filter
        if (auth()->check() && auth()->user()->role !== 'admin') {
            $tools = $tools->filter(function ($t) use ($hiddenToolIds, $hideOverdueTools) {
                if (in_array($t->id, $hiddenToolIds)) return false;
                if ($hideOverdueTools == '1' && $t->status_kalibrasi === 'overdue') return false;
                return true;
            });
        }

        // Fetch unique names and sections for filters
        $uniqueNames = CalibrationTool::where('plant_id', $plant->id)->distinct()->orderBy('name_alat')->pluck('name_alat');
        $uniqueBagian = CalibrationTool::where('plant_id', $plant->id)->distinct()->orderBy('bagian')->pluck('bagian');

        return view('calibration.tools.index', compact('tools', 'plantCode', 'year', 'availableYears', 'uniqueNames', 'uniqueBagian', 'hiddenToolIds', 'hideOverdueTools'));
    }

    public function toolsPdf(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $year = $request->input('year', 'all');

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plant ? $plant->id : null);

        $query = $this->getToolsQuery($request, $plant, $year);
        $tools = $query->get();

        // Apply Status Filter via Collection
        if ($request->filled('status_kalibrasi')) {
            $statusFilter = $request->status_kalibrasi;
            $tools = $tools->filter(function($t) use ($statusFilter) {
                if ($statusFilter === 'calibrated') return in_array($t->status_kalibrasi, ['calibrated', 'due_soon']);
                return $t->status_kalibrasi === $statusFilter;
            });
        }

        // Apply Non-Admin Hidden Tools Filter
        if (auth()->check() && auth()->user()->role !== 'admin') {
            $tools = $tools->filter(function ($t) use ($hiddenToolIds, $hideOverdueTools) {
                if (in_array($t->id, $hiddenToolIds)) return false;
                if ($hideOverdueTools == '1' && $t->status_kalibrasi === 'overdue') return false;
                return true;
            });
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('calibration.tools.pdf', compact('tools', 'plantCode', 'year', 'plant', 'request'))
            ->setPaper('a4', 'landscape');

        $filename = 'Master_Data_Alat_Ukur_' . date('Ymd_His') . '.pdf';
        return $pdf->stream($filename);
    }

    public function toolsPrint(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $year = $request->input('year', 'all');

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plant ? $plant->id : null);

        $query = $this->getToolsQuery($request, $plant, $year);
        $tools = $query->get();

        // Apply Status Filter via Collection
        if ($request->filled('status_kalibrasi')) {
            $statusFilter = $request->status_kalibrasi;
            $tools = $tools->filter(function($t) use ($statusFilter) {
                if ($statusFilter === 'calibrated') return in_array($t->status_kalibrasi, ['calibrated', 'due_soon']);
                return $t->status_kalibrasi === $statusFilter;
            });
        }

        // Apply Non-Admin Hidden Tools Filter
        if (auth()->check() && auth()->user()->role !== 'admin') {
            $tools = $tools->filter(function ($t) use ($hiddenToolIds, $hideOverdueTools) {
                if (in_array($t->id, $hiddenToolIds)) return false;
                if ($hideOverdueTools == '1' && $t->status_kalibrasi === 'overdue') return false;
                return true;
            });
        }

        return view('calibration.tools.print', compact('tools', 'plantCode', 'year', 'plant', 'request'));
    }

    private function getHiddenToolsSettings($plantId)
    {
        $setting = GeneralSetting::where('key', 'hidden_tools_calibration')
            ->where('plant_code', $plantId ?? 'global')
            ->first();

        $hiddenToolIds = [];
        if ($setting && !empty($setting->value)) {
            $decoded = json_decode($setting->value, true);
            if (is_array($decoded)) {
                $hiddenToolIds = array_values(array_filter($decoded));
            }
        }

        $settingOverdue = GeneralSetting::where('key', 'hide_overdue_tools_calibration')
            ->where('plant_code', $plantId ?? 'global')
            ->first();

        $hideOverdueTools = ($settingOverdue && $settingOverdue->value == '1') ? '1' : '0';

        return [$hiddenToolIds, $hideOverdueTools];
    }

    public function getHiddenToolsModalData(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $plantId = $plant ? $plant->id : null;

        [$hiddenToolIds, $hideOverdueTools] = $this->getHiddenToolsSettings($plantId);

        $allTools = CalibrationTool::where('plant_id', $plant->id)
            ->orderBy('name_alat')
            ->get();

        $sortedAllTools = $allTools->sortByDesc(function ($tool) use ($hiddenToolIds) {
            return in_array($tool->id, $hiddenToolIds ?? []);
        });

        $html = view('calibration.tools.partials.hidden_tools_rows', compact('sortedAllTools', 'hiddenToolIds'))->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'count_hidden' => count($hiddenToolIds),
            'hide_overdue_tools' => $hideOverdueTools
        ]);
    }

    public function updateHiddenTools(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();
        $plantId = $plant ? $plant->id : null;

        $hiddenToolIds = $request->input('hidden_tool_ids', []);
        $hideOverdueTools = $request->has('hide_overdue_tools') ? '1' : '0';

        if (!is_array($hiddenToolIds)) {
            $hiddenToolIds = [];
        }

        $hiddenToolIds = array_values(array_unique(array_filter($hiddenToolIds)));

        GeneralSetting::updateOrCreate(
            [
                'key' => 'hidden_tools_calibration',
                'plant_code' => $plantId ?? 'global',
            ],
            [
                'category' => 'calibration_hidden_tools',
                'value' => json_encode($hiddenToolIds),
                'description' => 'Hidden Tool IDs for Calibration Master'
            ]
        );

        GeneralSetting::updateOrCreate(
            [
                'key' => 'hide_overdue_tools_calibration',
                'plant_code' => $plantId ?? 'global',
            ],
            [
                'category' => 'calibration_hidden_tools',
                'value' => $hideOverdueTools,
                'description' => 'Option to hide overdue calibration tools for non-admins'
            ]
        );

        ActivityLogger::log('updated', null, "Memperbarui konfigurasi alat tersembunyi Kalibrasi (Hidden Tools: " . count($hiddenToolIds) . ", Hide Overdue: {$hideOverdueTools})");

        return redirect()->back()->with('success', 'Konfigurasi alat tersembunyi kalibrasi berhasil diperbarui.');
    }

    private function getToolsQuery(Request $request, $plant, $year)
    {
        $query = CalibrationTool::where('plant_id', $plant->id)
            ->withCount('verifications as all_verifications_count')
            ->with([
                'verifications' => function ($q) use ($year) {
                    if ($year !== 'all') {
                        $q->whereYear('tanggal_verifikasi', $year);
                    }
                },
                'schedules' => function ($q) use ($year) {
                    if ($year !== 'all') {
                        $q->whereYear('schedule_date', $year);
                    }
                },
                'pendingLogs' => function ($q) use ($year) {
                    if ($year !== 'all') {
                        $q->whereYear('reported_date', $year);
                    }
                }
            ]);

        // Apply year filter if not 'all'
        if ($year !== 'all') {
            $query->where(function ($q) use ($year, $request) {
                // If a specific tool is requested, allow it regardless of activity in this year
                if ($request->filled('tool_id')) {
                    $q->where('id', $request->tool_id);
                }

                $q->orWhere(function ($subQ) use ($year) {
                    $subQ->whereHas('verifications', function ($q2) use ($year) {
                        $q2->whereYear('tanggal_verifikasi', $year);
                    })
                        ->orWhereHas('schedules', function ($q2) use ($year) {
                            $q2->whereYear('schedule_date', $year);
                        })
                        ->orWhereYear('schedule_planning', $year);
                });
            });
        }

        // Filter Tool ID (Click-to-filter dari Chart)
        if ($request->filled('tool_id')) {
            $query->where('id', $request->tool_id);
        }

        // Filter Nama Alat (Explicit)
        if ($request->filled('name_alat')) {
            $query->where('name_alat', 'LIKE', '%' . $request->name_alat . '%');
        }

        // Filter Bagian (Explicit)
        if ($request->filled('bagian')) {
            $query->where('bagian', $request->bagian);
        }

        // Filter Tanggal Schedule Planning
        if ($request->filled('start_date')) {
            $query->whereDate('schedule_planning', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('schedule_planning', '<=', $request->end_date);
        }

        // Filter Frekuensi Kalibrasi
        if ($request->filled('frequency')) {
            if ($request->frequency === '1_year') {
                $query->where('frekuensi_kalibrasi', 'LIKE', '%1 TAHUN%')
                    ->orWhere('frekuensi_kalibrasi', 'LIKE', '%1 YEAR%');
            } elseif ($request->frequency === 'more_than_1_year') {
                $query->where(function ($q) {
                    $q->where('frekuensi_kalibrasi', 'REGEXP', '[2-9] TAHUN|[2-9] YEAR|TAHUN|YEAR')
                        ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 TAHUN%')
                        ->where('frekuensi_kalibrasi', 'NOT LIKE', '%1 YEAR%')
                        ->where('frekuensi_kalibrasi', 'NOT LIKE', '%BULAN%')
                        ->where('frekuensi_kalibrasi', 'NOT LIKE', '%MONTH%');
                });
            }
        }

        // Filter Jenis Kalibrasi
        if ($request->filled('jenis_kalibrasi')) {
            $query->where('jenis_kalibrasi', $request->jenis_kalibrasi);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bagian', 'LIKE', "%{$search}%")
                    ->orWhere('name_alat', 'LIKE', "%{$search}%")
                    ->orWhere('serial_number', 'LIKE', "%{$search}%")
                    ->orWhere('range', 'LIKE', "%{$search}%")
                    ->orWhere('resolusi', 'LIKE', "%{$search}%")
                    ->orWhere('frekuensi_kalibrasi', 'LIKE', "%{$search}%")
                    ->orWhere('riwayat_kalibrasi', 'LIKE', "%{$search}%")
                    ->orWhere('jenis_kalibrasi', 'LIKE', "%{$search}%")
                    ->orWhereHas('schedules', function ($q2) use ($search) {
                        $q2->where('pr_number', 'LIKE', "%{$search}%");
                    });

                // Special handling for date searching if needed
                $q->orWhere('tanggal_beli', 'LIKE', "%{$search}%");
            });
        }

        return $query;
    }



    public function toolsStore(Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateFileUpload($request, 'certification');

        $request->validate([
            'plant' => 'required|string',
            'bagian' => 'required|string',
            'name_alat' => 'required|string',
            'merk' => 'nullable|string',
            'serial_number' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($request) {
                    $plant = Plant::where('code', $request->plant)->first();
                    if ($plant) {
                        $exists = CalibrationTool::where('serial_number', $value)
                            ->where('plant_id', $plant->id)
                            ->exists();
                        if ($exists) {
                            $fail('Serial Number ini sudah terdaftar di plant ini.');
                        }
                    }
                }
            ],
            'range' => 'nullable|string',
            'resolusi' => 'nullable|string',
            'tanggal_beli' => 'nullable|date',
            'frekuensi_kalibrasi' => 'required|string',
            'jenis_kalibrasi' => 'required|string',
            'schedule_planning' => 'nullable|array',
            'schedule_planning.*' => 'nullable|date',
            'certification' => 'nullable|sometimes|file|mimes:pdf|max:10240',
        ]);

        $plant = Plant::where('code', $request->plant)->first();

        $data = $request->except(['certification', 'plant', 'schedule_planning']);
        $data['plant_id'] = $plant->id;

        // Use the first schedule as the main schedule_planning for legacy purposes
        $data['schedule_planning'] = (!empty($request->schedule_planning) && !empty($request->schedule_planning[0])) 
            ? $request->schedule_planning[0] 
            : null;

        if ($request->hasFile('certification')) {
            if (!Storage::disk('public')->exists('calibration/tools')) {
                Storage::disk('public')->makeDirectory('calibration/tools');
            }

            $file = $request->file('certification');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('calibration/tools', $filename, 'public');
            $data['certification_path'] = $path;
        }

        // Removal of strtoupper logic for jenis_kalibrasi as per user request for case-sensitive data
        $tool = CalibrationTool::create($data);
        ActivityLogger::log('created', $tool, "Menambahkan Master Data Alat Kalibrasi baru: {$tool->name_alat}");

        // Save multiple schedules
        if ($request->has('schedule_planning') && is_array($request->schedule_planning)) {
            foreach ($request->schedule_planning as $date) {
                if (!empty($date)) {
                    $tool->schedules()->create(['schedule_date' => $date]);
                }
            }
        }

        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.tools.index', [
            'plant' => $request->plant,
            'year' => $request->input('year', date('Y'))
        ])
            ->with('success', 'Master Data Alat berhasil disimpan.');
    }

    public function toolsEdit($id, Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action. Managers can only perform approvals.');
        }
        $tool = CalibrationTool::findOrFail($id);
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        if ($request->ajax() || $request->wantsJson()) {
            $tool->load('schedules');

            // Format dates to prevent timezone shifts in JS serialization
            if ($tool->tanggal_beli) {
                $tool->tanggal_beli_formatted = \Carbon\Carbon::parse($tool->tanggal_beli)->format('Y-m-d');
            }

            $tool->schedules->each(function ($sch) {
                $sch->schedule_date_formatted = \Carbon\Carbon::parse($sch->schedule_date)->format('Y-m-d');
            });

            return response()->json([
                'tool' => $tool,
                'plantCode' => $plantCode,
                'certification_url' => $tool->certification_path ? route('calibration.tools.serve-pdf', $tool->id) : null,
                'certification_name' => $tool->certification_path ? preg_replace('/^\d+_/', '', basename($tool->certification_path)) : null
            ]);
        }
        return view('calibration.tools.edit', compact('tool', 'plantCode'));
    }

    public function toolsUpdate(Request $request, $id)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action.');
        }

        $this->validateFileUpload($request, 'certification');

        $request->validate([
            'plant' => 'required|string',
            'bagian' => 'required|string',
            'name_alat' => 'required|string',
            'merk' => 'nullable|string',
            'serial_number' => [
                'required',
                'string',
                function ($attribute, $value, $fail) use ($request, $id) {
                    $plant = Plant::where('code', $request->plant)->first();
                    if ($plant) {
                        $exists = CalibrationTool::where('serial_number', $value)
                            ->where('plant_id', $plant->id)
                            ->where('id', '!=', $id)
                            ->exists();
                        if ($exists) {
                            $fail('Serial Number ini sudah digunakan oleh alat lain di plant ini.');
                        }
                    }
                }
            ],
            'range' => 'nullable|string',
            'resolusi' => 'nullable|string',
            'tanggal_beli' => 'nullable|date',
            'frekuensi_kalibrasi' => 'required|string',
            'jenis_kalibrasi' => 'required|string',
            'schedule_planning' => 'nullable|array',
            'schedule_planning.*' => 'nullable|date',
            'certification' => 'nullable|sometimes|file|mimes:pdf|max:10240',
        ]);

        $tool = CalibrationTool::findOrFail($id);
        $data = $request->except(['certification', 'delete_certification', 'plant', 'schedule_planning']);

        // Use the first schedule as the main schedule_planning for legacy purposes
        $data['schedule_planning'] = !empty($request->schedule_planning) ? $request->schedule_planning[0] : null;

        if ($request->hasFile('certification')) {
            if (!Storage::disk('public')->exists('calibration/tools')) {
                Storage::disk('public')->makeDirectory('calibration/tools');
            }

            // Delete old file if exists
            if ($tool->certification_path) {
                Storage::disk('public')->delete($tool->certification_path);
            }

            $file = $request->file('certification');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('calibration/tools', $filename, 'public');
            $data['certification_path'] = $path;
        } elseif ($request->input('delete_certification') == '1') {
            if ($tool->certification_path) {
                Storage::disk('public')->delete($tool->certification_path);
            }
            $data['certification_path'] = null;
        }

        // Removal of strtoupper logic for jenis_kalibrasi as per user request for case-sensitive data
        $tool->update($data);
        ActivityLogger::log('updated', $tool, "Memperbarui Master Data Alat Kalibrasi: {$tool->name_alat}");

        // Sync schedules: Match by ID to preserve PR numbers/dates
        $inputDates = $request->input('schedule_planning', []);
        $inputIds = $request->input('schedule_ids', []); // IDs of existing schedules to keep/update
        $inputPrNumbers = $request->input('schedule_pr_numbers', []); // PR numbers from edit form

        $existingIds = $tool->schedules()->pluck('id')->toArray();

        // 1. Delete schedules that are no longer in the request
        $toDelete = array_diff($existingIds, $inputIds);
        if (!empty($toDelete)) {
            $tool->schedules()->whereIn('id', $toDelete)->delete();
        }

        // 2. Update or Create schedules
        foreach ($inputDates as $index => $date) {
            $scheduleId = isset($inputIds[$index]) ? $inputIds[$index] : null;
            $prNumber = isset($inputPrNumbers[$index]) ? $inputPrNumbers[$index] : null;

            if (!empty($date)) {
                if ($scheduleId && in_array($scheduleId, $existingIds)) {
                    // Update existing
                    $updateData = ['schedule_date' => $date];

                    // Only update PR if it's provided in the edit form
                    $currentSch = $tool->schedules()->find($scheduleId);
                    if ($prNumber !== null && $currentSch->pr_number !== $prNumber) {
                        $updateData['pr_number'] = $prNumber;
                        $updateData['pr_date'] = empty($prNumber) ? null : now();
                    }

                    $tool->schedules()->where('id', $scheduleId)->update($updateData);
                } else {
                    // Create new
                    $tool->schedules()->create([
                        'schedule_date' => $date,
                        'pr_number' => $prNumber,
                        'pr_date' => empty($prNumber) ? null : now()
                    ]);
                }
            }
        }

        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.tools.index', [
            'plant' => $request->plant,
            'year' => $request->input('year', date('Y'))
        ])
            ->with('success', 'Master Data Alat berhasil diperbarui.');
    }

    public function toolsDestroy($id, Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action. Managers can only perform approvals.');
        }
        $tool = CalibrationTool::findOrFail($id);

        // Delete associated certification file
        if ($tool->certification_path) {
            Storage::disk('public')->delete($tool->certification_path);
        }

        // Delete associated verifications
        foreach ($tool->verifications as $v) {
            if ($v->certification_path) {
                Storage::disk('public')->delete($v->certification_path);
            }
            $v->delete();
        }

        $toolName = $tool->name_alat;
        $plantCode = $request->input('plant') ?? ($tool->plant ? $tool->plant->code : 'jakarta');
        $tool->delete();
        ActivityLogger::log('deleted', null, "Menghapus Master Data Alat Kalibrasi: {$toolName}");
        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.tools.index', [
            'plant' => $plantCode,
            'year' => $request->input('year', date('Y'))
        ])
            ->with('success', 'Master Data Alat dan seluruh riwayat verifikasinya berhasil dihapus.');
    }

    public function storeProblemLog(Request $request)
    {
        $request->validate([
            'calibration_tool_id' => 'required|exists:calibration_tools,id',
            'problem_type' => 'required|in:ERROR,RUSAK',
            'description' => 'required|string',
            'reported_date' => 'required|date',
            'action_taken' => 'required|string',
            'plant' => 'required|string',
            'evidence_report' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $tool = CalibrationTool::findOrFail($request->calibration_tool_id);
        $actionTaken = $request->action_taken;

        if ($request->problem_type === 'RUSAK') {
            $tool->update(['status' => 'BROKEN']);
            // Soft Delete schedules so they can be restored if judgment is OK
            $tool->schedules()->delete();
        }

        $evidencePath = null;
        if ($request->hasFile('evidence_report')) {
            $evidencePath = $request->file('evidence_report')->store('calibration/evidence', 'public');
        }

        $tool->logs()->create([
            'problem_type' => $request->problem_type,
            'action_taken' => $actionTaken,
            'description' => $request->description,
            'reported_date' => $request->reported_date,
            'evidence_report' => $evidencePath,
            'user_id' => auth()->id(),
        ]);
        ActivityLogger::log('created', $tool, "Melaporkan masalah ({$request->problem_type}) pada alat kalibrasi: {$tool->name_alat}");
        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.tools.index', [
            'plant' => $request->plant,
            'year' => $request->input('year', date('Y'))
        ])
            ->with('success', 'Laporan masalah berhasil disimpan.');
    }

    public function updateProblemJudgment(Request $request, $id)
    {
        $log = CalibrationToolLog::findOrFail($id);
        $tool = $log->tool;

        // Authorization check: Admin, Manager, Asst Manager, and Supervisor (supervisor/spv) can judge
        if (!in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'supervisor', 'spv'])) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'judgment_status' => 'required|in:OK,NG',
            'judgment_remarks' => 'nullable|string',
            'plant' => 'required|string',
            'evidence_judgment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $updateData = [
            'judgment_status' => $request->judgment_status,
            'judgment_remarks' => $request->judgment_remarks,
            'judged_by' => auth()->id(),
            'judged_at' => now(),
        ];

        if ($request->hasFile('evidence_judgment')) {
            // Delete old file if exists
            if ($log->evidence_judgment) {
                Storage::disk('public')->delete($log->evidence_judgment);
            }
            $updateData['evidence_judgment'] = $request->file('evidence_judgment')->store('calibration/evidence', 'public');
        }

        $log->update($updateData);
        ActivityLogger::log('updated', $tool, "Memberikan judgment ({$request->judgment_status}) pada laporan masalah alat: {$tool->name_alat}");

        if ($request->judgment_status === 'OK') {
            // Restore tool if it was broken
            if ($tool->status === 'BROKEN') {
                $tool->update(['status' => 'ACTIVE']);
                // Restore soft-deleted schedules
                $tool->schedules()->restore();
            }
            $message = 'Judgment OK berhasil disimpan. Alat kembali ACTIVE.';
        } else {
            // If NG, soft-delete the tool to remove from master data & schedules
            $tool->schedules()->delete();
            $tool->delete();
            $message = 'Judgment NG berhasil disimpan. Alat telah dihapus.';
        }

        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.tools.problem-logs', [
            'plant' => $request->plant,
            'year' => $request->input('year', date('Y'))
        ])->with('success', $message);
    }

    public function updateProblemLog(Request $request, $id)
    {
        if (!in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'spv'])) {
            abort(403, 'Unauthorized action.');
        }

        $log = CalibrationToolLog::findOrFail($id);
        $tool = $log->tool;

        $request->validate([
            'problem_type' => 'required|in:ERROR,RUSAK',
            'description' => 'required|string',
            'reported_date' => 'required|date',
            'action_taken' => 'required|string',
            'plant' => 'required|string',
            'evidence_report' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $oldType = $log->problem_type;
        $newType = $request->problem_type;

        if ($oldType !== $newType) {
            if ($newType === 'RUSAK') {
                $tool->update(['status' => 'BROKEN']);
                $tool->schedules()->delete();
            } else {
                $tool->update(['status' => 'ACTIVE']);
                $tool->schedules()->restore();
            }
        }

        $updateData = [
            'problem_type' => $request->problem_type,
            'description' => $request->description,
            'reported_date' => $request->reported_date,
            'action_taken' => $request->action_taken,
        ];

        if ($request->hasFile('evidence_report')) {
            // Delete old file if exists
            if ($log->evidence_report) {
                Storage::disk('public')->delete($log->evidence_report);
            }
            $updateData['evidence_report'] = $request->file('evidence_report')->store('calibration/evidence', 'public');
        }

        $log->update($updateData);
        ActivityLogger::log('updated', $tool, "Memperbarui laporan masalah pada alat kalibrasi: {$tool->name_alat}");

        return redirect()->route('calibration.tools.problem-logs', [
            'plant' => $request->plant,
            'year' => $request->input('year', date('Y'))
        ])->with('success', 'Laporan masalah berhasil diperbarui.');
    }

    public function destroyProblemLog($id, Request $request)
    {
        if (!in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'spv'])) {
            abort(403, 'Unauthorized action.');
        }

        $log = CalibrationToolLog::findOrFail($id);

        if ($log->problem_type === 'RUSAK' && $log->tool->status === 'BROKEN') {
            $log->tool->update(['status' => 'ACTIVE']);
            $log->tool->schedules()->restore();
        }

        $toolName = $log->tool->name_alat;
        $log->delete();
        ActivityLogger::log('deleted', null, "Menghapus laporan masalah pada alat kalibrasi: {$toolName}");

        return redirect()->route('calibration.tools.problem-logs', [
            'plant' => $request->input('plant', 'jakarta'),
            'year' => $request->input('year', date('Y'))
        ])->with('success', 'Laporan masalah berhasil dihapus.');
    }

    public function problemLogs(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        $year = $request->input('year', date('Y'));

        $query = CalibrationToolLog::with([
            'tool' => function ($q) {
                $q->withTrashed();
            },
            'tool.plant',
            'user'
        ])
            ->whereHas('tool', function ($q) use ($plant) {
                $q->withTrashed()->where('plant_id', $plant->id);
            });

        // Filter by tool_id if provided
        if ($request->filled('tool_id')) {
            $query->where('calibration_tool_id', $request->tool_id);
        } elseif ($year !== 'all') {
            // Apply year filter only if no tool_id and year is not 'all'
            $query->whereYear('reported_date', $year);
        }

        $logs = $query->latest('reported_date')->get();

        $tool = null;
        if ($request->filled('tool_id')) {
            $tool = \App\Models\CalibrationTool::withTrashed()->find($request->tool_id);
        }

        return view('calibration.tools.problem_logs', compact('logs', 'plantCode', 'year', 'tool'));
    }

    public function verificationsIndex(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        // Get available years from verifications for this plant
        $availableYears = CalibrationVerification::where('plant_id', $plant->id)
            ->whereNotNull('tanggal_verifikasi')
            ->selectRaw('YEAR(tanggal_verifikasi) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();

        // Default to latest year available, otherwise current year
        $defaultYear = !empty($availableYears) ? $availableYears[0] : date('Y');
        $year = $request->input('year', $defaultYear);

        // Ensure current year is in the list if not already there
        if (!in_array(date('Y'), $availableYears)) {
            $availableYears[] = (int)date('Y');
            rsort($availableYears);
        }

        // Get unique values for filters from this plant's verifications
        $uniqueNames = CalibrationVerification::where('plant_id', $plant->id)->distinct()->pluck('name_alat')->sort();
        $uniqueMerks = CalibrationVerification::where('plant_id', $plant->id)->whereNotNull('merk')->distinct()->pluck('merk')->sort();
        $uniqueSerials = CalibrationVerification::where('plant_id', $plant->id)->whereNotNull('serial_number')->distinct()->pluck('serial_number')->sort();

        $query = CalibrationVerification::where('plant_id', $plant->id)
            ->with('tool')
            ->where(function ($q) use ($year, $request) {
                if ($request->filled('tool_id')) {
                    $q->where('tool_id', $request->tool_id);
                } elseif ($year !== 'all' && $year !== '') {
                    $q->whereYear('tanggal_verifikasi', $year);
                }
            });

        // Filter Nama Alat
        if ($request->filled('name_alat')) {
            $query->where('name_alat', $request->name_alat);
        }

        // Filter Merk
        if ($request->filled('merk')) {
            $query->where('merk', $request->merk);
        }

        // Filter Serial Number
        if ($request->filled('serial_number')) {
            $query->where('serial_number', $request->serial_number);
        }

        // Filter Search (General)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_alat', 'LIKE', "%{$search}%")
                    ->orWhere('serial_number', 'LIKE', "%{$search}%")
                    ->orWhere('merk', 'LIKE', "%{$search}%");
            });
        }

        // Filter Judgment
        if ($request->filled('judgment')) {
            $query->where('judgment', $request->judgment);
        }

        // Filter Tanggal Verifikasi
        if ($request->filled('start_date')) {
            $query->whereDate('tanggal_verifikasi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal_verifikasi', '<=', $request->end_date);
        }

        // Filter Tool ID (Click-to-filter dari Chart Actual)
        if ($request->filled('tool_id')) {
            $query->where('tool_id', $request->tool_id);
        }

        $verifications = $query->latest('tanggal_verifikasi')->get();

        $tools = CalibrationTool::where('plant_id', $plant->id)->with('schedules')->orderBy('name_alat')->get();

        return view('calibration.verifications.index', compact(
            'verifications', 
            'plantCode', 
            'tools', 
            'year', 
            'availableYears', 
            'uniqueNames', 
            'uniqueMerks', 
            'uniqueSerials'
        ));
    }

    public function verificationsPdf(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        // Get default year if not provided
        if (!$request->filled('year')) {
            $latestYear = CalibrationVerification::where('plant_id', $plant->id)
                ->whereNotNull('tanggal_verifikasi')
                ->selectRaw('YEAR(tanggal_verifikasi) as year')
                ->orderBy('year', 'desc')
                ->value('year');
            $year = $latestYear ?: date('Y');
        } else {
            $year = $request->year;
        }

        $query = CalibrationVerification::where('plant_id', $plant->id)
            ->with('tool')
            ->whereYear('tanggal_verifikasi', $year);

        // Filter Nama Alat
        if ($request->filled('name_alat')) {
            $query->where('name_alat', $request->name_alat);
        }

        // Filter Merk
        if ($request->filled('merk')) {
            $query->where('merk', $request->merk);
        }

        // Filter Serial Number
        if ($request->filled('serial_number')) {
            $query->where('serial_number', $request->serial_number);
        }

        // Filter Search (General)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_alat', 'LIKE', "%{$search}%")
                    ->orWhere('serial_number', 'LIKE', "%{$search}%")
                    ->orWhere('merk', 'LIKE', "%{$search}%");
            });
        }

        // Filter Judgment
        if ($request->filled('judgment')) {
            $query->where('judgment', $request->judgment);
        }

        // Filter Tanggal Verifikasi
        if ($request->filled('start_date')) {
            $query->whereDate('tanggal_verifikasi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal_verifikasi', '<=', $request->end_date);
        }

        // Filter Tool ID
        if ($request->filled('tool_id')) {
            $query->where('tool_id', $request->tool_id);
        }

        $verifications = $query->latest('tanggal_verifikasi')->get();

        // Generate PDF
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('calibration.verifications.pdf', compact('verifications', 'plantCode', 'request'))
            ->setPaper('a4', 'landscape');

        $filename = 'Laporan_Hasil_Verifikasi_' . date('Ymd_His') . '.pdf';
        if ($request->filled('tool_id') && $verifications->count() > 0) {
            $first = $verifications->first();
            $safeName = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $first->name_alat);
            $safeSerial = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $first->serial_number);
            $filename = "Hasil Verifikasi ($safeName-$safeSerial).pdf";
        }

        return $pdf->stream($filename);
    }

    public function verificationsPrint(Request $request)
    {
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        // Get default year if not provided
        if (!$request->filled('year')) {
            $latestYear = CalibrationVerification::where('plant_id', $plant->id)
                ->whereNotNull('tanggal_verifikasi')
                ->selectRaw('YEAR(tanggal_verifikasi) as year')
                ->orderBy('year', 'desc')
                ->value('year');
            $year = $latestYear ?: date('Y');
        } else {
            $year = $request->year;
        }

        // Default to today if no date filter
        $startDate = $request->input('start_date', date('Y-m-d'));
        $endDate   = $request->input('end_date',   date('Y-m-d'));

        $query = CalibrationVerification::where('plant_id', $plant->id)
            ->with('tool')
            ->whereYear('tanggal_verifikasi', $year);

        // Filter Nama Alat
        if ($request->filled('name_alat')) {
            $query->where('name_alat', $request->name_alat);
        }

        // Filter Merk
        if ($request->filled('merk')) {
            $query->where('merk', $request->merk);
        }

        // Filter Serial Number
        if ($request->filled('serial_number')) {
            $query->where('serial_number', $request->serial_number);
        }

        // Filter Search (General)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_alat', 'LIKE', "%{$search}%")
                    ->orWhere('serial_number', 'LIKE', "%{$search}%")
                    ->orWhere('merk', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal_verifikasi', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal_verifikasi', '<=', $request->end_date);
        }

        // Filter Judgment
        if ($request->filled('judgment')) {
            $query->where('judgment', $request->judgment);
        }

        // Filter Tool ID
        if ($request->filled('tool_id')) {
            $query->where('tool_id', $request->tool_id);
        }

        $verifications = $query->orderBy('tanggal_verifikasi')->get();

        $plantName = strtolower($plantCode) === 'jakarta' ? 'Jakarta' : 'Karawang';

        return view('calibration.verifications.print', compact(
            'verifications', 'plantCode', 'plantName', 'startDate', 'endDate', 'year'
        ));
    }


    public function verificationsQrPdf($id)
    {
        $verification = CalibrationVerification::with('tool')->findOrFail($id);
        $plantCode = $verification->plant ? $verification->plant->code : 'jakarta';

        // Prepare data for QR Code
        $data = "CALIBRATION VERIFICATION REPORT\n";
        $data .= "-------------------------------\n";
        $data .= "Nama Alat: " . $verification->name_alat . "\n";
        $data .= "Merk: " . $verification->merk . "\n";
        $data .= "Serial Number: " . $verification->serial_number . "\n";
        $data .= "Rentang Ukur: " . $verification->rentang_ukur . "\n";
        $data .= "Resolusi: " . $verification->resolusi . "\n";
        $data .= "Tgl Kalibrasi: " . ($verification->tanggal_kalibrasi ? \Carbon\Carbon::parse($verification->tanggal_kalibrasi)->format('d/m/Y') : '-') . "\n";
        $data .= "Tgl Verifikasi: " . ($verification->tanggal_verifikasi ? \Carbon\Carbon::parse($verification->tanggal_verifikasi)->format('d/m/Y') : '-') . "\n";
        $data .= "Next Kalibrasi: " . ($verification->next_kalibrasi ? \Carbon\Carbon::parse($verification->next_kalibrasi)->format('d/m/Y') : '-') . "\n";

        $data .= "\nHASIL PENGUKURAN:\n";
        if (is_array($verification->nilai_alat)) {
            foreach ($verification->nilai_alat as $index => $nilai) {
                $data .= "- Nilai: $nilai, Koreksi: " . ($verification->nilai_koreksi[$index] ?? '-') .
                    ", Hasil: " . ($verification->hasil_verifikasi[$index] ?? '-') . "\n";
            }
        }

        $data .= "\nJUDGMENT: " . $verification->judgment . "\n";
        $data .= "-------------------------------\n";
        $data .= "QC IPP - " . date('Y');

        // Generate QR Code with library's base64 helper (Now using PNG)
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_H,
            'addQuietzone' => true,
            'outputBase64' => true,
            'imageTransparent' => true,
        ]);
        $qrCodeDataUrl = (new QRCode($options))->render($data);

        // Strip the data URL prefix "data:image/png;base64," for existing template compatibility
        $qrCode = $qrCodeDataUrl;
        if (strpos($qrCodeDataUrl, ',') !== false) {
            $qrCode = substr($qrCodeDataUrl, strpos($qrCodeDataUrl, ',') + 1);
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('calibration.verifications.qr_pdf', compact('verification', 'plantCode', 'qrCode'))
            ->setPaper('a4', 'portrait');

        $safeName = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->name_alat);
        $safeSerial = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->serial_number);
        return $pdf->stream("Hasil Verifikasi ($safeName-$safeSerial).pdf");
    }

    public function verificationsQrData($id)
    {
        try {
            $verification = CalibrationVerification::with('tool')->findOrFail($id);

            // Public download URL (for scanning)
            // Use route() which is more reliable for subfolders, but allow override if needed
            $downloadUrl = route('public.calibration.download', ['id' => $verification->id]);

            $baseUrl = env('QR_BASE_URL');
            if ($baseUrl) {
                $baseUrl = rtrim($baseUrl, '/');
                // If QR_BASE_URL is set, we replace the scheme/host/port part of the route
                $parsedRoute = parse_url($downloadUrl);
                $path = $parsedRoute['path'] ?? '';
                $downloadUrl = $baseUrl . $path;
            }

            \Illuminate\Support\Facades\Log::info('QR Generated for Verification: ' . $verification->id . ' | URL: ' . $downloadUrl);

            // Generate QR Code using library's base64 output (Now using PNG)
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel' => QRCode::ECC_H,
                'addQuietzone' => true,
                'outputBase64' => true,
                'imageTransparent' => true,
            ]);
            $qrCodeDataUrl = (new QRCode($options))->render($downloadUrl);

            // Strip prefix for frontend compatibility
            $qrCodeBase64 = $qrCodeDataUrl;
            if (strpos($qrCodeDataUrl, ',') !== false) {
                $qrCodeBase64 = substr($qrCodeDataUrl, strpos($qrCodeDataUrl, ',') + 1);
            }

            return response()->json([
                'verification' => $verification,
                'qr_code' => $qrCodeBase64,
                'download_url' => $downloadUrl
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('QR Data Error: ' . $e->getMessage());
            return response()->json([
                'error' => true,
                'message' => 'Failed to generate QR Code: ' . $e->getMessage()
            ], 500);
        }
    }

    public function publicVerificationsDownload($id)
    {
        $verification = CalibrationVerification::with(['tool', 'plant'])->findOrFail($id);
        $plantCode = $verification->plant ? $verification->plant->code : 'jakarta';

        // 1. Generate Laporan Hasil (Halaman 1)
        // Kita gunakan data yang sama seperti verificationsQrPdf tetapi link QR di hal 1 dibuang atau tetap ada?
        // Untuk memudahkan, kita generate Hal 1 dulu.
        $dataReport = "CALIBRATION VERIFICATION REPORT\n";
        // ... (data string QR yang sebelumnya) ...
        // Sebenarnya kita tidak perlu QR Code di dalam PDF yang didownload via QR (agar tidak rekursif/bingung)
        // Kita buat Hal 1 tanpa QR Code dominan atau gunakan template yang ada.

        // Public download URL
        $downloadUrl = route('public.calibration.download', ['id' => $verification->id]);

        $baseUrl = env('QR_BASE_URL');
        if ($baseUrl) {
            $baseUrl = rtrim($baseUrl, '/');
            $parsedRoute = parse_url($downloadUrl);
            $path = $parsedRoute['path'] ?? '';
            $downloadUrl = $baseUrl . $path;
        }

        // Generate Hal 1 QR Code using PNG
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_H,
            'addQuietzone' => true,
            'outputBase64' => true,
            'imageTransparent' => true,
        ]);
        $qrCodeDataUrlHal1 = (new QRCode($options))->render($downloadUrl);

        $qrCodeHal1 = $qrCodeDataUrlHal1;
        if (strpos($qrCodeDataUrlHal1, ',') !== false) {
            $qrCodeHal1 = substr($qrCodeDataUrlHal1, strpos($qrCodeDataUrlHal1, ',') + 1);
        }

        $pdfReport = \Barryvdh\DomPDF\Facade\Pdf::loadView('calibration.verifications.qr_pdf', [
            'verification' => $verification,
            'plantCode' => $plantCode,
            'qrCode' => $qrCodeHal1
        ])->setPaper('a4', 'portrait');

        $reportContent = $pdfReport->output();

        // 2. Jika tidak ada sertifikat, kirim Hal 1 saja
        if (!$verification->certification_path) {
            $safeName = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->name_alat);
            $safeSerial = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->serial_number);
            $filename = "Hasil Verifikasi ($safeName-$safeSerial).pdf";
            return response($reportContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        // 3. Gabungkan Hal 1 dan Sertifikat (Halaman 2+) menggunakan FPDI
        $pdfMerge = new Fpdi();

        // Simpan sementara Hal 1
        $tempReportPath = tempnam(sys_get_temp_dir(), 'report_') . '.pdf';
        file_put_contents($tempReportPath, $reportContent);

        // Tambahkan Halaman dari Laporan QC
        $pageCount = $pdfMerge->setSourceFile($tempReportPath);
        for ($n = 1; $n <= $pageCount; $n++) {
            $tplIdx = $pdfMerge->importPage($n);
            $pdfMerge->AddPage();
            $pdfMerge->useTemplate($tplIdx);
        }

        // Tambahkan Halaman dari Sertifikat Asli
        $certificatePath = storage_path('app/public/' . $verification->certification_path);
        if (file_exists($certificatePath)) {
            try {
                $certPageCount = $pdfMerge->setSourceFile($certificatePath);
                for ($n = 1; $n <= $certPageCount; $n++) {
                    $tplIdx = $pdfMerge->importPage($n);
                    $pdfMerge->AddPage();
                    $pdfMerge->useTemplate($tplIdx);
                }
            } catch (\Exception $e) {
                // Jika sertifikat gagal di-import (misal versi PDF tidak kompatibel), kita skip atau tetap kirim Hal 1?
                // Untuk sekarang kita lanjut saja dengan Hal 1 yang sudah ada.
            }
        }

        $safeName = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->name_alat);
        $safeSerial = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->serial_number);
        $finalFilename = "Hasil Verifikasi ($safeName-$safeSerial).pdf";

        $finalOutput = $pdfMerge->Output('S', $finalFilename);

        // Clean up temp file
        @unlink($tempReportPath);

        return response($finalOutput)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $finalFilename . '"');
    }



    public function verificationsStore(Request $request)
    {
        try {
            if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
                abort(403, 'Unauthorized action.');
            }
            try {
                $this->validateFileUpload($request, 'certification');

                $request->validate([
                    'tool_id' => 'required|exists:calibration_tools,id',
                    'name_alat' => 'required|string',
                    'merk' => 'required|string',
                    'serial_number' => 'required|string',
                    'rentang_ukur' => 'required|string',
                    'resolusi' => 'required|string',
                    'frekuensi_kalibrasi' => 'required|string',
                    'tanggal_kalibrasi' => 'required|date',
                    'tanggal_verifikasi' => 'required|date',
                    'next_kalibrasi' => 'required|date',
                    'nilai_alat' => 'nullable|array',
                    'nilai_koreksi' => 'nullable|array',
                    'nilai_ketidakpastian' => 'nullable|array',
                    'hasil_verifikasi' => 'nullable|array',
                    'judgment' => 'required|string',
                    'std_toleransi' => 'required|string',
                    'acuan_toleransi' => 'required|string',
                    'certification' => 'nullable|sometimes|file|mimes:pdf|max:10240',
                    'plant' => 'required|string',
                ]);
            } catch (ValidationException $e) {
                session()->flash('modal', 'create');
                throw $e;
            }

            // Check for duplicate entry: same tool, same verification date, same calibration date
            $exists = CalibrationVerification::where('tool_id', $request->tool_id)
                ->where('tanggal_verifikasi', $request->tanggal_verifikasi)
                ->where('tanggal_kalibrasi', $request->tanggal_kalibrasi)
                ->exists();
            
            if ($exists) {
                return back()->withInput()->with('error', 'Data verifikasi untuk alat ini pada tanggal tersebut sudah ada. Silakan periksa kembali.');
            }

            $plant = Plant::where('code', $request->plant)->firstOrFail();

            $data = $request->except(['certification', 'plant', '_token']);
            $data['plant_id'] = $plant->id;

            if ($request->hasFile('certification')) {
                if (!Storage::disk('public')->exists('calibration/verifications')) {
                    Storage::disk('public')->makeDirectory('calibration/verifications');
                }

                $file = $request->file('certification');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('calibration/verifications', $filename, 'public');
                $data['certification_path'] = $path;
            }

            $verification = CalibrationVerification::create($data);
            ActivityLogger::log('created', $verification, "Menambahkan data verifikasi alat kalibrasi: {$verification->name_alat}");

            // Update tool's schedule planning and sync master data
            $tool = CalibrationTool::find($request->tool_id);
            if ($tool) {
                // Increment riwayat_kalibrasi based on previous value
                $currentRiwayat = $tool->riwayat_kalibrasi;
                $currentCount = (int) preg_replace('/[^0-9]/', '', $currentRiwayat ?? '0');
                $newRiwayat = ($currentCount + 1) . ' Kali';
                
                $tool->update([
                    'name_alat' => $request->name_alat,
                    'merk' => $request->merk,
                    'serial_number' => $request->serial_number,
                    'range' => $request->rentang_ukur,
                    'resolusi' => $request->resolusi,
                    'frekuensi_kalibrasi' => $request->frekuensi_kalibrasi,
                    'schedule_planning' => $request->next_kalibrasi,
                    'riwayat_kalibrasi' => $newRiwayat
                ]);

                // Sync next_kalibrasi to schedules table if it doesn't exist
                $exists = $tool->schedules()->where('schedule_date', $request->next_kalibrasi)->exists();
                if (!$exists) {
                    $tool->schedules()->create(['schedule_date' => $request->next_kalibrasi]);
                }
            }

            \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

            return redirect()->route('calibration.tools.index', [
                'plant' => $request->plant,
                'year' => date('Y', strtotime($request->tanggal_verifikasi))
            ])
                ->with('success', 'Data Verifikasi berhasil disimpan.');

        } catch (ValidationException $e) {
            \Illuminate\Support\Facades\Log::warning('Validation Failed:', $e->errors());
            session()->flash('modal', 'create');
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Calibration Store Error: ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return back()->withInput()->with('error', 'Gagal menyimpan data ke database: ' . $e->getMessage());
        }
    }

    public function verificationsEdit($id, Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action. Managers can only perform approvals.');
        }
        $verification = CalibrationVerification::findOrFail($id);
        $plantCode = $request->input('plant', auth()->user()->plant ? auth()->user()->plant->code : 'jakarta');
        $plant = Plant::where('code', $plantCode)->first();

        $tools = CalibrationTool::where('plant_id', $plant->id)->with('schedules')->get();

        if ($request->ajax()) {
            // Format dates to prevent timezone shifts in JS serialization
            $verification->tanggal_kalibrasi_formatted = $verification->tanggal_kalibrasi ? \Carbon\Carbon::parse($verification->tanggal_kalibrasi)->format('Y-m-d') : null;
            $verification->tanggal_verifikasi_formatted = $verification->tanggal_verifikasi ? \Carbon\Carbon::parse($verification->tanggal_verifikasi)->format('Y-m-d') : null;
            $verification->next_kalibrasi_formatted = $verification->next_kalibrasi ? \Carbon\Carbon::parse($verification->next_kalibrasi)->format('Y-m-d') : null;

            return response()->json([
                'verification' => $verification,
                'tools' => $tools,
                'plantCode' => $plantCode,
                'certification_url' => $verification->certification_path ? route('calibration.verifications.serve-pdf', $verification->id) : null,
                'certification_name' => $verification->certification_path ? preg_replace('/^\d+_/', '', basename($verification->certification_path)) : null
            ]);
        }

        return view('calibration.verifications.edit', compact('verification', 'tools', 'plantCode'));
    }

    public function verificationsUpdate(Request $request, $id)
    {
        try {
            if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
                abort(403, 'Unauthorized action.');
            }
            try {
                $this->validateFileUpload($request, 'certification');

                $request->validate([
                    'tool_id' => 'required|exists:calibration_tools,id',
                    'name_alat' => 'required|string',
                    'merk' => 'required|string',
                    'serial_number' => 'required|string',
                    'rentang_ukur' => 'required|string',
                    'resolusi' => 'required|string',
                    'frekuensi_kalibrasi' => 'required|string',
                    'tanggal_kalibrasi' => 'required|date',
                    'tanggal_verifikasi' => 'required|date',
                    'next_kalibrasi' => 'required|date',
                    'nilai_alat' => 'nullable|array',
                    'nilai_koreksi' => 'nullable|array',
                    'nilai_ketidakpastian' => 'nullable|array',
                    'hasil_verifikasi' => 'nullable|array',
                    'judgment' => 'required|string',
                    'std_toleransi' => 'required|string',
                    'acuan_toleransi' => 'required|string',
                    'certification' => 'nullable|sometimes|file|mimes:pdf|max:10240',
                    'plant' => 'required|string',
                ]);
            } catch (ValidationException $e) {
                session()->flash('modal', 'edit');
                session()->flash('edit_id', $id);
                throw $e;
            }

            // Check for duplicate entry: same tool, same verification date, same calibration date (excluding current record)
            $exists = CalibrationVerification::where('tool_id', $request->tool_id)
                ->where('tanggal_verifikasi', $request->tanggal_verifikasi)
                ->where('tanggal_kalibrasi', $request->tanggal_kalibrasi)
                ->where('id', '!=', $id)
                ->exists();
            
            if ($exists) {
                return back()->withInput()->with('error', 'Data verifikasi untuk alat ini pada tanggal tersebut sudah ada. Silakan periksa kembali.');
            }

            $verification = CalibrationVerification::findOrFail($id);
            $oldToolId = $verification->tool_id;
            $newToolId = $request->tool_id;
            
            $data = $request->except(['certification', 'delete_certification', 'plant', '_token', '_method']);

            if ($request->hasFile('certification')) {
                if (!Storage::disk('public')->exists('calibration/verifications')) {
                    Storage::disk('public')->makeDirectory('calibration/verifications');
                }

                // Delete old file
                if ($verification->certification_path) {
                    Storage::disk('public')->delete($verification->certification_path);
                }

                $file = $request->file('certification');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('calibration/verifications', $filename, 'public');
                $data['certification_path'] = $path;
            } elseif ($request->input('delete_certification') == '1') {
                if ($verification->certification_path) {
                    Storage::disk('public')->delete($verification->certification_path);
                }
                $data['certification_path'] = null;
            }

            $verification->update($data);
            ActivityLogger::log('updated', $verification, "Memperbarui data verifikasi alat kalibrasi: {$verification->name_alat}");

            // Update tool's schedule planning and sync master data
            $tool = CalibrationTool::find($request->tool_id);
            if ($tool) {
                $tool->update([
                    'name_alat' => $request->name_alat,
                    'merk' => $request->merk,
                    'serial_number' => $request->serial_number,
                    'range' => $request->rentang_ukur,
                    'resolusi' => $request->resolusi,
                    'frekuensi_kalibrasi' => $request->frekuensi_kalibrasi,
                    'schedule_planning' => $request->next_kalibrasi
                ]);

                // Sync next_kalibrasi to schedules table if it doesn't exist
                $exists = $tool->schedules()->where('schedule_date', $request->next_kalibrasi)->exists();
                if (!$exists) {
                    $tool->schedules()->create(['schedule_date' => $request->next_kalibrasi]);
                }

                // If tool changed, adjust both tools' riwayat_kalibrasi
                if ($oldToolId != $newToolId) {
                    $oldTool = CalibrationTool::find($oldToolId);
                    if ($oldTool) {
                        $oldC = (int) preg_replace('/[^0-9]/', '', $oldTool->riwayat_kalibrasi ?? '1');
                        $oldTool->update(['riwayat_kalibrasi' => max(0, $oldC - 1) . ' Kali']);
                    }
                    
                    $newC = (int) preg_replace('/[^0-9]/', '', $tool->riwayat_kalibrasi ?? '0');
                    $tool->update(['riwayat_kalibrasi' => ($newC + 1) . ' Kali']);
                }
                // If it's the same tool, we don't update riwayat_kalibrasi during an edit
                // to preserve manual offsets or lifetime counters.
            }

            \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

            return redirect()->route('calibration.verifications.index', [
                'plant' => $request->plant,
                'year' => $request->input('year', date('Y'))
            ])
                ->with('success', 'Data Verifikasi berhasil diperbarui.');

        } catch (ValidationException $e) {
            \Illuminate\Support\Facades\Log::warning('Validation Failed (Update):', $e->errors());
            session()->flash('modal', 'edit');
            session()->flash('edit_id', $id);
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Calibration Update Error (ID: ' . $id . '): ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return back()->withInput()->with('error', 'Gagal memperbarui data di database: ' . $e->getMessage());
        }
    }

    public function verificationsDestroy($id, Request $request)
    {
        if (in_array(auth()->user()->role, ['manager', 'asst_manager'])) {
            abort(403, 'Unauthorized action. Managers can only perform approvals.');
        }
        $verification = CalibrationVerification::findOrFail($id);

        if ($verification->certification_path) {
            Storage::disk('public')->delete($verification->certification_path);
        }

        $tool = $verification->tool;
        $toolName = $verification->name_alat;
        $plantCode = $request->input('plant') ?? ($verification->plant ? $verification->plant->code : ($tool && $tool->plant ? $tool->plant->code : 'jakarta'));
        $verification->delete();
        ActivityLogger::log('deleted', null, "Menghapus data verifikasi alat kalibrasi: {$toolName}");

        // Update riwayat_kalibrasi count after deletion (Decrementing existing value)
        if ($tool) {
            $currentC = (int) preg_replace('/[^0-9]/', '', $tool->riwayat_kalibrasi ?? '1');
            $tool->update(['riwayat_kalibrasi' => max(0, $currentC - 1) . ' Kali']);
        }

        \Illuminate\Support\Facades\Cache::forget('notifications_calibration_due_soon_v2');

        return redirect()->route('calibration.verifications.index', [
            'plant' => $plantCode,
            'year' => $request->input('year', date('Y'))
        ])
            ->with('success', 'Data Verifikasi berhasil dihapus.');
    }

    public function updatePr(Request $request)
    {
        $request->validate([
            'tool_id' => 'required|exists:calibration_tools,id',
            'pr_number' => 'nullable|string',
        ]);

        // Find or create a schedule record for this tool in the current year
        $schedule = \App\Models\CalibrationToolSchedule::where('tool_id', $request->tool_id)
            ->whereYear('schedule_date', date('Y'))
            ->first();

        if (!$schedule) {
            $schedule = \App\Models\CalibrationToolSchedule::create([
                'tool_id' => $request->tool_id,
                'schedule_date' => now()->toDateString(),
            ]);
        }

        if (empty($request->pr_number)) {
            $schedule->pr_number = null;
            $schedule->pr_date = null;
        } else {
            if ($schedule->pr_number !== $request->pr_number) {
                $schedule->pr_number = $request->pr_number;
                $schedule->pr_date = now();
            }
        }

        $schedule->save();
        ActivityLogger::log('updated', $schedule->tool, "Memperbarui PR Number pada alat kalibrasi: {$schedule->tool->name_alat}");

        return response()->json([
            'success' => true,
            'message' => 'PR berhasil diperbarui.',
            'pr_date' => $schedule->pr_date ? \Carbon\Carbon::parse($schedule->pr_date)->format('d/m/Y') : '-'
        ]);
    }

    private function validateFileUpload(Request $request, $key)
    {
        if ($request->hasFile($key)) {
            $file = $request->file($key);
            if (!$file->isValid()) {
                $error = $file->getError();
                $message = $file->getErrorMessage();

                if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                    $message = "File size exceeds server limit (upload_max_filesize: " . ini_get('upload_max_filesize') . ").";
                }

                throw ValidationException::withMessages([$key => $message]);
            }
        }
    }

    /**
     * Serve master tool certificate PDF
     */
    public function serveToolPdf($id, Request $request)
    {
        $tool = CalibrationTool::findOrFail($id);
        if (!$tool->certification_path) {
            abort(404, 'Sertifikat tidak ditemukan.');
        }

        $path = storage_path('app/public/' . $tool->certification_path);
        if (!file_exists($path)) {
            abort(404, 'File sertifikat tidak ditemukan di server.');
        }

        $safeFilename = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $tool->name_alat) . '_Sertifikat.pdf';

        if ($request->query('download')) {
            return response()->download($path, $safeFilename);
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"'
        ]);
    }

    /**
     * Serve verification certificate PDF
     */
    public function serveVerificationPdf($id, Request $request)
    {
        $verification = CalibrationVerification::findOrFail($id);
        if (!$verification->certification_path) {
            abort(404, 'Sertifikat tidak ditemukan.');
        }

        $path = storage_path('app/public/' . $verification->certification_path);
        if (!file_exists($path)) {
            abort(404, 'File sertifikat tidak ditemukan di server.');
        }

        $safeFilename = str_replace([' ', '/', '\\', ':', '*', '?', '"', '<', '>', '|'], '_', $verification->name_alat) . '_Sertifikat_Verifikasi.pdf';

        if ($request->query('download')) {
            return response()->download($path, $safeFilename);
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"'
        ]);
    }
}
