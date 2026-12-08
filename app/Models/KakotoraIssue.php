<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KakotoraIssue extends Model
{
    protected $fillable = [
        'kakotora_id',
        'issue_date',
        'foto_path',
        'form_analysis_path',
    ];

    /**
     * Parent kakotora record.
     */
    public function kakotora()
    {
        return $this->belongsTo(Kakotora::class);
    }

    /**
     * Get the URL for the form analysis file.
     */
    public function getFormAnalysisUrlAttribute(): ?string
    {
        return $this->form_analysis_path ? asset('storage/' . $this->form_analysis_path) : null;
    }

    /**
     * Get the URL for the foto file.
     */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto_path ? asset('storage/' . $this->foto_path) : null;
    }

    /**
     * Safely format the issue_date attribute.
     */
    public function formatIssueDate(string $format = 'd/m/Y'): string
    {
        if (empty($this->issue_date)) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($this->issue_date)->format($format);
        } catch (\Throwable $e) {
            return (string) $this->issue_date;
        }
    }
}
