<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill roles.description for rows that are currently NULL or empty.
     * Embedded inline so this migration stays self-contained after removing
     * config('permission_groups.role_descriptions').
     */
    private const ROLE_DESCRIPTIONS = [
        'department-head' => 'Grade evaluations, view Overtime forms, and approve PRs at department level.',
        'hrd-manager' => 'Final-approve evaluations, view all eval tabs company-wide',
        'general-manager' => 'Final-approve evaluations, view all Overtime forms, and approve PRs at GM level.',
        'verificator' => 'Final review for Overtime forms and PR verification.',
        'director' => 'Company-wide PR and Overtime approval authority (Final step).',
        'staff' => 'Submit, edit, and cancel Purchase Requests and Overtime forms.',
        'purchaser' => 'Process approved PRs for purchasing and manage POs.',
        'purchasing-manager' => 'Manage PR approval rules and view all logs',
        'accounting-officer' => 'Review and process accounting aspects of PRs and Overtime.',
        'accounting-admin' => 'Accounting administrator with authority to settle and modify invoice payment statuses.',
        'inventory' => 'Manage stock, assets, and maintenance inventory.',
        'quality' => 'Process verification reports and manage defect categories.',
        'production' => 'Manage SPK oversight and production operations.',
        'procurement' => 'Full procurement cycle management, including POs and forecasting.',
        'finance' => 'Manage budgets, expenses, and financial reporting.',
        'accounting' => 'General accounting access and budget verification.',
        'sales' => 'Manage customer forecasts and related data.',
        'operations' => 'Manage delivery notes, vehicles, destinations, and SPK.',
        'logistics' => 'Handle delivery notes and vehicle management.',
        'compliance' => 'Manage compliance requirements and file library.',
        'hr' => 'Personnel management, trainings, and compliance oversight.',
        'hrd' => 'Human Resource Development and personnel management.',
        'manager' => 'Broadcast viewing access across multiple operational modules.',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasColumn('roles', 'description')) {
            return;
        }

        foreach (self::ROLE_DESCRIPTIONS as $roleName => $description) {
            DB::table('roles')
                ->where('name', $roleName)
                ->where(function ($query) {
                    $query->whereNull('description')
                        ->orWhere('description', '');
                })
                ->update(['description' => $description]);
        }
    }

    public function down(): void
    {
        // Data backfill migration: intentionally left as a no-op to avoid
        // wiping admin-edited descriptions on rollback.
    }
};
