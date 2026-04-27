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
        Schema::table('sales', function (Blueprint $table) {
            $table->string('customer_name')->nullable()->after('headquarter_id');
            $table->string('customer_phone')->nullable()->after('customer_name');
            $table->string('customer_id_card')->nullable()->after('customer_phone');
            $table->string('customer_email')->nullable()->after('customer_id_card');
            $table->string('customer_address')->nullable()->after('customer_email');
            $table->enum('sale_type', ['retail', 'wholesale'])->default('retail')->after('customer_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'customer_name',
                'customer_phone',
                'customer_id_card',
                'customer_email',
                'customer_address',
                'sale_type'
            ]);
        });
    }
};
