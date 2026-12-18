<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client feedback (second meeting):
 * - lot number and mukim, so officers can search by lot
 * - zone (the department works in zones, each with its own officers)
 * - when the "deadline in 2 working days" reminder was sent (sent once)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('lot_no', 100)->nullable()->after('site_address');
            $table->string('mukim', 100)->nullable()->after('lot_no');
            $table->string('zone', 50)->nullable()->after('mukim');
            $table->timestamp('deadline_reminder_sent_at')->nullable()->after('submitted_at');
            $table->index('lot_no');
            $table->index('zone');
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['lot_no']);
            $table->dropIndex(['zone']);
            $table->dropColumn(['lot_no', 'mukim', 'zone', 'deadline_reminder_sent_at']);
        });
    }
};
