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
        Schema::table('invoices', function (Blueprint $table) {
            $table->time('event_start_time')->nullable()->after('event_date');
            $table->time('event_end_time')->nullable()->after('event_start_time');
            $table->unsignedBigInteger('event_type_id')->nullable()->after('event_type');
            $table->unsignedBigInteger('hall_id')->nullable()->after('hall');
            $table->decimal('discount_percent', 6, 2)->default(0)->after('discount');
            $table->decimal('discount_amount', 14, 2)->default(0)->after('discount_percent');
            $table->decimal('service_charge_percent', 6, 2)->default(0)->after('service_charges');
            $table->decimal('service_charge_amount', 14, 2)->default(0)->after('service_charge_percent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'event_start_time', 'event_end_time', 'event_type_id', 'hall_id',
                'discount_percent', 'discount_amount', 'service_charge_percent', 'service_charge_amount',
            ]);
        });
    }
};
