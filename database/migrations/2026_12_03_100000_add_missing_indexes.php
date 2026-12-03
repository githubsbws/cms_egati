<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes PostgreSQL does not create on its own: foreign key columns used in joins, filters and eager loading,
 * the owner of a record (winner_out visibility) and the audit log user filter.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<list<string>>>
     */
    private array $indexes = [
        'procurement_attachments' => [['record_id', 'kind']],
        'procurement_records' => [['vendor_id'], ['agency_id'], ['method_id'], ['work_type_id'], ['created_by']],
        'audit_logs' => [['user_name']],
        'post_images' => [['post_id']],
        'posts' => [['category_id']],
        'career_jobs' => [['category_id']],
        'career_job_documents' => [['job_id']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes): void {
                foreach ($indexes as $columns) {
                    if (! Schema::hasIndex($table, $columns)) {
                        $blueprint->index($columns);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes): void {
                foreach ($indexes as $columns) {
                    if (Schema::hasIndex($table, $columns)) {
                        $blueprint->dropIndex($columns);
                    }
                }
            });
        }
    }
};
