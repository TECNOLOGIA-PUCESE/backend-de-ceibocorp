<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_size_id')->constrained('plant_sizes')->cascadeOnDelete();
            $table->foreignId('headquarter_id')->constrained('headquarters')->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->integer('recovery_quantity')->default(0);
            $table->string('description')->nullable();
            $table->enum('status', ['pending_arrival', 'exit_slope', 'pending_registration', 'available', 'in_transportation', 'not_available'])->default('available');
            $table->timestamps();

            // Evita duplicados: un plant_size solo tiene un registro de stock por sede
            $table->unique(['plant_size_id', 'headquarter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
