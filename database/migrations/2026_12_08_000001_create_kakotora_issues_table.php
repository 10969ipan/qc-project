<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kakotora_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kakotora_id')->constrained('kakotoras')->onDelete('cascade');
            $table->date('issue_date')->nullable();
            $table->string('foto_path')->nullable();
            $table->string('form_analysis_path')->nullable();
            $table->timestamps();

            $table->index(['kakotora_id', 'issue_date']);
        });

        // Backfill existing kakotoras data safely into kakotora_issues
        $rows = DB::table('kakotoras')->select('id', 'issue_date', 'foto_path', 'form_analysis_path', 'created_at', 'updated_at')->get();
        $now = now();

        foreach ($rows as $row) {
            $dates = [];
            if (!empty($row->issue_date)) {
                $dates = array_values(array_filter(array_map('trim', explode(',', $row->issue_date))));
            }

            if (empty($dates)) {
                if (!empty($row->foto_path) || !empty($row->form_analysis_path)) {
                    DB::table('kakotora_issues')->insert([
                        'kakotora_id' => $row->id,
                        'issue_date' => null,
                        'foto_path' => $row->foto_path,
                        'form_analysis_path' => $row->form_analysis_path,
                        'created_at' => $row->created_at ?? $now,
                        'updated_at' => $row->updated_at ?? $now,
                    ]);
                }
                continue;
            }

            foreach ($dates as $idx => $rawDate) {
                $parsedDate = null;
                try {
                    $parsedDate = \Carbon\Carbon::parse($rawDate)->format('Y-m-d');
                } catch (\Throwable $e) {
                    $parsedDate = null;
                }

                DB::table('kakotora_issues')->insert([
                    'kakotora_id' => $row->id,
                    'issue_date' => $parsedDate,
                    'foto_path' => $idx === 0 ? $row->foto_path : null,
                    'form_analysis_path' => $idx === 0 ? $row->form_analysis_path : null,
                    'created_at' => $row->created_at ?? $now,
                    'updated_at' => $row->updated_at ?? $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kakotora_issues');
    }
};
