<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Purge the unused Form Adjust tables and bridge columns from verification_items.
     * Legacy creation migrations are intentionally kept intact for migration history.
     */
    public function up(): void
    {
        // Drop child table first to respect any foreign key relationships.
        Schema::dropIfExists('form_adjust_masters');
        Schema::dropIfExists('header_form_adjusts');
        Schema::dropIfExists('master_data_adjust');

        if (Schema::hasTable('verification_items')) {
            $columnsToDrop = array_values(array_filter(
                ['fg_measure', 'fg_warehouse_name', 'remark'],
                fn (string $column): bool => Schema::hasColumn('verification_items', $column)
            ));

            if ($columnsToDrop !== []) {
                Schema::table('verification_items', function (Blueprint $table) use ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }

    /**
     * Irreversible purge migration: Form Adjust has been removed from the codebase.
     */
    public function down(): void
    {
        // Intentionally left blank.
    }
};
