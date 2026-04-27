<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('transfer_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('transfers')->cascadeOnDelete();
            $table->foreignId('plant_size_id')->constrained('plant_sizes')->cascadeOnDelete();
            $table->integer('quantity');
            $table->integer('received_quantity')->nullable();
            $table->integer('quantity_good')->nullable();
            $table->integer('quantity_recovery')->nullable();
            $table->integer('quantity_discarded')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_details');
    }
};