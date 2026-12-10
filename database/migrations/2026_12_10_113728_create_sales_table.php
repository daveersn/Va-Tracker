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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('after_investment_id')->nullable()->constrained('investments')->restrictOnDelete();
            $table->date('sold_on');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('sold_quantity');
            $table->unsignedBigInteger('fees')->default(0);
            $table->unsignedBigInteger('gross_proceeds');
            $table->bigInteger('net_proceeds');
            $table->unsignedBigInteger('sold_cost');
            $table->bigInteger('realized_result');
            $table->unsignedBigInteger('quantity_after');
            $table->unsignedBigInteger('cost_after');
            $table->unsignedBigInteger('remaining_value');
            $table->boolean('reduce_target');
            $table->unsignedBigInteger('target_before');
            $table->unsignedBigInteger('target_after');
            $table->date('target_effective_period')->nullable();
            $table->timestamps();
            $table->index(['plan_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
