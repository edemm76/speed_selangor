<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Committee meeting for an application (SSMS-UC-400). One row per application.
 *
 * Part 1, filled in when the officer verifies the documents ("Sahkan & Jadualkan Mesyuarat"):
 *   the Pegawai Bertanggungjawab (typed in, not a system user) and the meeting name and date/time.
 *   The application is then "Dalam Semakan". The date can be changed later.
 * Part 2, filled in after the meeting ("Rekod Keputusan"):
 *   result, reason / amendments, who approved, minutes summary and minutes PDF.
 *   The application then shows "Keputusan".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id('meeting_id');
            $table->foreignId('application_id')->unique()
                ->constrained('applications', 'application_id')
                ->cascadeOnDelete();

            // Part 1: appointment + schedule
            $table->string('officer_name');                  // Pegawai Bertanggungjawab
            $table->string('officer_position');
            $table->string('officer_department');
            $table->string('meeting_title');                 // e.g. Mesyuarat JK OSC Bil. 5/2026
            $table->dateTime('meeting_at');                  // date and time of the meeting
            $table->string('department');                    // department that handles the meeting
            $table->unsignedTinyInteger('reschedule_count')->default(0);
            $table->foreignId('scheduled_by_admin_id')->nullable()
                ->constrained('administrators', 'admin_id')
                ->nullOnDelete();

            // Part 2: decision (empty until the meeting result is recorded)
            $table->string('result')->nullable();            // App\Enums\MeetingResult
            $table->text('reason')->nullable();              // compulsory when rejected
            $table->text('amendments')->nullable();          // compulsory when approved with amendments
            $table->string('approver_name')->nullable();     // who gave the decision / approval
            $table->string('approver_position')->nullable();
            $table->text('minutes_summary')->nullable();
            $table->string('minutes_file_name')->nullable(); // minutes PDF (applicant can download it)
            $table->string('minutes_file_path')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('recorded_by_admin_id')->nullable()
                ->constrained('administrators', 'admin_id')
                ->nullOnDelete();

            // Meeting reminders already sent (so each one is sent only once)
            $table->dateTime('reminder_sent_at')->nullable();
            $table->dateTime('overdue_alert_sent_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
