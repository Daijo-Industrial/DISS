<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fg_transport_costs', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->index();
            $table->string('currency', 3)->default('IDR');
            $table->enum('cost_basis', ['per_pcs', 'per_box', 'per_trip'])->default('per_pcs');
            $table->decimal('amount', 15, 4);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['item_code', 'is_active']);
            $table->index(['item_code', 'effective_from']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fg_transport_costs');
    }
};
