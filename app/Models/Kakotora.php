<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kakotora extends Model
{
    public const MOVE_PLANT_ROLES = [
        'admin',
        'manager',
        'manager_qc',
        'asst_manager',
        'asst_manager_qc',
        'supervisor',
        'supervisor_qc',
        'spv',
    ];

    public static function canMovePlant($user = null): bool
    {
        $user = $user ?: auth()->user();
        return $user && in_array($user->role, self::MOVE_PLANT_ROLES, true);
    }
    protected $fillable = [
        'plant',
        'date',
        'no_reg',
        'issue_date',
        'rev_model',
        'family',
        'category_nm_mp',
        'category_claim',
        'model',
        'part_name',
        'part_number',
        'mould',
        'owner_mould',
        'similar_part',
        'section',
        'process',
        'problem',
        'cause',
        'countermeasure',
        'pic',
        'supplier',
        'defect_category',
        'status',
        'foto_path',
        'form_analysis_path',
        'remarks',
    ];

    /**
     * Child issue dates and evidences.
     */
    public function issues()
    {
        return $this->hasMany(KakotoraIssue::class)->orderBy('id');
    }

    /**
     * Get the URL for the form analysis file.
     */
    public function getFormAnalysisUrlAttribute()
    {
        return $this->form_analysis_path ? asset('storage/' . $this->form_analysis_path) : null;
    }

    /**
     * Get the URL for the foto file.
     */
    public function getFotoUrlAttribute()
    {
        return $this->foto_path ? asset('storage/' . $this->foto_path) : null;
    }

    /**
     * Safely format the date attribute.
     */
    public function formatDate(string $format = 'd/m/Y'): string
    {
        if (empty($this->date)) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($this->date)->format($format);
        } catch (\Throwable $e) {
            return (string) $this->date;
        }
    }

    /**
     * Safely get array of formatted issue dates.
     */
    public function formatIssueDates(string $format = 'd/m/Y'): array
    {
        if (empty($this->issue_date)) {
            return [];
        }

        $dates = array_filter(array_map('trim', explode(',', $this->issue_date)));
        $result = [];

        foreach ($dates as $d) {
            try {
                $result[] = \Carbon\Carbon::parse($d)->format($format);
            } catch (\Throwable $e) {
                $result[] = $d;
            }
        }

        return $result;
    }

    /**
     * Resolve FontAwesome icon and button class based on file extension.
     */
    public static function fileIconMeta(?string $path): array
    {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => ['icon' => 'fas fa-file-pdf', 'btn' => 'btn-outline-danger', 'text' => 'text-danger', 'label' => 'PDF'],
            'ppt', 'pptx' => ['icon' => 'fas fa-file-powerpoint', 'btn' => 'btn-outline-warning', 'text' => 'text-warning', 'label' => 'PowerPoint'],
            'xls', 'xlsx' => ['icon' => 'fas fa-file-excel', 'btn' => 'btn-outline-success', 'text' => 'text-success', 'label' => 'Excel'],
            'doc', 'docx' => ['icon' => 'fas fa-file-word', 'btn' => 'btn-outline-primary', 'text' => 'text-primary', 'label' => 'Word'],
            'jpg', 'jpeg', 'png', 'gif', 'webp' => ['icon' => 'fas fa-image', 'btn' => 'btn-outline-info', 'text' => 'text-info', 'label' => 'Image'],
            default => ['icon' => 'fas fa-file-alt', 'btn' => 'btn-outline-info', 'text' => 'text-info', 'label' => 'File'],
        };
    }

    /**
     * Strip timestamp / internal prefixes from stored filename for clean display.
     */
    public static function displayFileName(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        return (string) preg_replace('/^\d+_(?:foto_)?(?:issue_\d+_)?/', '', basename($path));
    }
}

