<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    protected $table = 'general_settings';
    
    protected $fillable = [
        'key', 
        'plant_code', 
        'category', 
        'value', 
        'description'
    ];

    /**
     * Helper to get a setting value
     */
    public static function getValue($key, $default = null)
    {
        try {
            $setting = self::where('key', $key)
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->orderBy('id', 'desc')
                ->first();

            if (!$setting) {
                $setting = self::where('key', $key)->first();
            }

            if (!$setting) return $default;

            $value = $setting->value;
            
            // Try to decode JSON if it looks like JSON
            if (is_string($value)) {
                $trimmed = trim($value);
                if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
                    $decoded = json_decode($trimmed, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        return $decoded;
                    }
                }
            }

            return $value;
        } catch (\Exception $e) {
            return $default;
        }
    }

    /**
     * Helper to get Document Header configuration
     */
    public static function getDocHeader($module, $plantCode, $defaults = [])
    {
        $setting = self::where('category', 'document_control')
            ->where('key', $module)
            ->where('plant_code', strtolower($plantCode))
            ->first();

        if ($setting) {
            $decoded = json_decode($setting->value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return array_merge($defaults, $decoded);
            }
        }

        return $defaults;
    }

    /**
     * Helper to get First Piece Approval Categories
     */
    public static function getFpaCategories()
    {
        $defaults = [
            'AWAL PRODUKSI',
            'OPERATOR ISTIRAHAT',
            'MATI LISTRIK',
            'PERBAIKAN NG',
            'UPDATE KETRIK',
            'GANTI MATERIAL',
            'PERBAIKAN MOLD',
            'PERBAIKAN MESIN',
        ];

        $settingVal = self::getValue('fpa_categories');
        if ($settingVal !== null && $settingVal !== '') {
            $raw = [];
            if (is_array($settingVal)) {
                $raw = $settingVal;
            } else {
                $str = trim((string) $settingVal);
                if ((str_starts_with($str, '"') && str_ends_with($str, '"')) || (str_starts_with($str, "'") && str_ends_with($str, "'"))) {
                    $str = trim(substr($str, 1, -1));
                    $str = stripslashes($str);
                }
                $decoded = json_decode($str, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $raw = preg_split('/\r\n|\r|\n|,/', $str);
                }
            }

            $clean = [];
            foreach ($raw as $item) {
                if (is_string($item) || is_numeric($item)) {
                    $val = strtoupper(trim((string) $item));
                    $val = trim($val, "[]\"'");
                    if ($val !== '') {
                        $clean[] = $val;
                    }
                }
            }

            if (!empty($clean)) {
                return array_values(array_unique($clean));
            }
        }

        return $defaults;
    }

    /**
     * Helper to get Measuring Tools (Alat Ukur) for In Process & FPA
     */
    public static function getMeasuringTools($plantIdentifier = null)
    {
        if ($plantIdentifier !== null) {
            $tools = MeasuringTool::getForPlant($plantIdentifier);
            if ($tools->isNotEmpty()) {
                return $tools->map(function ($tool) {
                    return $tool->display_name;
                })->values()->toArray();
            }
        }

        $defaults = [
            'CALIPER',
            'THICKNESS GAUGE',
            'FEELER GAUGE',
            'PUSH-PULL',
        ];

        $settingVal = self::getValue('measuring_tools');
        if ($settingVal !== null && $settingVal !== '') {
            $raw = [];
            if (is_array($settingVal)) {
                $raw = $settingVal;
            } else {
                $str = trim((string) $settingVal);
                if ((str_starts_with($str, '"') && str_ends_with($str, '"')) || (str_starts_with($str, "'") && str_ends_with($str, "'"))) {
                    $str = trim(substr($str, 1, -1));
                    $str = stripslashes($str);
                }
                $decoded = json_decode($str, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $raw = preg_split('/\r\n|\r|\n|,/', $str);
                }
            }

            $clean = [];
            foreach ($raw as $item) {
                if (is_string($item) || is_numeric($item)) {
                    $val = strtoupper(trim((string) $item));
                    $val = trim($val, "[]\"'");
                    if ($val !== '') {
                        $clean[] = $val;
                    }
                }
            }

            if (!empty($clean)) {
                return array_values(array_unique($clean));
            }
        }

        return $defaults;
    }

    /**
     * Get list of SPV User IDs authorized to approve Master Data Items
     * Returns empty array if not configured (allowing all SPVs as default fallback)
     */
    public static function getItemApproverSpvIds(): array
    {
        $val = self::getValue('master_item_spv_approvers');
        if (empty($val)) {
            return [];
        }

        if (is_array($val)) {
            return array_values(array_unique(array_map('intval', array_filter($val, 'is_numeric'))));
        }

        if (is_string($val)) {
            $decoded = json_decode($val, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_values(array_unique(array_map('intval', array_filter($decoded, 'is_numeric'))));
            }
            $parts = preg_split('/[,\r\n\s]+/', trim($val));
            return array_values(array_unique(array_map('intval', array_filter($parts, 'is_numeric'))));
        }

        return [];
    }

    /**
     * Check if a specific user is authorized as SPV Approver for Master Data Item
     */
    public static function isUserItemSpvApprover($userId): bool
    {
        $assignedIds = self::getItemApproverSpvIds();
        if (empty($assignedIds)) {
            return true; // Fallback jika setting belum dikonfigurasi
        }
        return in_array((int) $userId, $assignedIds, true);
    }

    /**
     * Ambil scope sumber data Performance Test untuk modal Lot Traceability.
     * Nilai valid: 'aktual' | 'trial' | 'both' (default: 'aktual').
     */
    public static function getTraceabilityPerformanceScope(): string
    {
        $val = strtolower(trim((string) self::getValue('traceability_performance_scope', 'aktual')));
        return in_array($val, ['aktual', 'trial', 'both'], true) ? $val : 'aktual';
    }
}
