<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public $withinTransaction = false;

    public function up(): void
    {
        // Los más consultados en los filtros de búsqueda
        Schema::table('plants', function (Blueprint $table) {
            $table->index('name');
            $table->index('category_id');
            $table->index('headquarter_id');
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->index('status');
            $table->index('headquarter_id');
            $table->index('created_at');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index('type');
            $table->index('created_at');
            $table->index('user_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index('created_at');
            $table->index('headquarter_id');
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_tables', function (Blueprint $table) {
            //
        });
    }
};
