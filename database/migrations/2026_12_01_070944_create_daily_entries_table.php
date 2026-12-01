<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entries', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->json('attendance')->nullable(); // {"Dhruvam": "full", "Het": "half", ...}
            $table->string('open_time', 5)->nullable(); // HH:MM
            $table->string('close_time', 5)->nullable();
            $table->decimal('sales_online', 12, 2)->default(0);
            $table->decimal('sales_offline', 12, 2)->default(0);
            $table->decimal('purchase_online', 12, 2)->default(0);
            $table->decimal('purchase_offline', 12, 2)->default(0);
            $table->decimal('expense_online', 12, 2)->default(0);
            $table->decimal('expense_offline', 12, 2)->default(0);
            $table->decimal('udhar', 12, 2)->default(0);
            $table->text('remark')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entries');
    }
};
