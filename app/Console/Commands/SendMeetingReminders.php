<?php

namespace App\Console\Commands;

use App\Models\Meeting;
use App\Services\Notifier;
use Illuminate\Console\Command;

/**
 * Meeting reminders for the officers (SSMS-UC-500):
 * 1. the day before a scheduled meeting ("Peringatan Mesyuarat Esok")
 * 2. once the meeting has passed and no decision is recorded yet ("Keputusan Mesyuarat Belum Direkod")
 * Each reminder is sent only once per meeting (if the date is changed, the reminders are reset).
 *
 * Run by hand:      php artisan speed:meeting-reminders
 * Runs every hour when the scheduler is running (routes/console.php).
 */
class SendMeetingReminders extends Command
{
    protected $signature = 'speed:meeting-reminders';

    protected $description = 'Hantar peringatan mesyuarat kepada pegawai (sehari sebelum, dan jika keputusan belum direkod)';

    public const TITLE_TOMORROW = 'Peringatan Mesyuarat Esok';
    public const TITLE_NO_DECISION = 'Keputusan Mesyuarat Belum Direkod';

    public function handle(): int
    {
        $sent = 0;

        // 1. Meetings tomorrow
        $tomorrow = Meeting::pending()
            ->whereNull('reminder_sent_at')
            ->whereBetween('meeting_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()])
            ->with('application.vendor')
            ->get();

        foreach ($tomorrow as $meeting) {
            $app = $meeting->application;
            Notifier::toAdmins($app, self::TITLE_TOMORROW,
                "{$meeting->meeting_title} bagi permohonan {$app->reference_no} (\"{$app->project_title}\") akan diadakan esok, "
                . "{$meeting->when()}.\nPegawai Bertanggungjawab: {$meeting->officer()}.");
            $meeting->update(['reminder_sent_at' => now()]);
            $sent++;
        }

        // 2. Meetings already held but no decision recorded
        $noDecision = Meeting::pending()
            ->whereNull('overdue_alert_sent_at')
            ->where('meeting_at', '<', now())
            ->with('application.vendor')
            ->get();

        foreach ($noDecision as $meeting) {
            $app = $meeting->application;
            Notifier::toAdmins($app, self::TITLE_NO_DECISION,
                "{$meeting->meeting_title} bagi permohonan {$app->reference_no} telah diadakan pada {$meeting->when()}, "
                . "tetapi keputusan belum direkod. Sila klik \"Rekod Keputusan\" supaya pemohon dimaklumkan.");
            $meeting->update(['overdue_alert_sent_at' => now()]);
            $sent++;
        }

        $this->info($sent . ' peringatan mesyuarat telah dihantar.');

        return self::SUCCESS;
    }
}
