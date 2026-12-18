<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Services\Notifier;
use Illuminate\Console\Command;

/**
 * Deadline reminder (client feedback): tell the officers when an application has only
 * a few working days left (default 2) before the Speed Selangor target and is still not
 * decided. Each application is reminded once (applications.deadline_reminder_sent_at).
 *
 * Run by hand:      php artisan speed:deadline-reminders
 * Runs every day at 8.00 am when the scheduler is running (routes/console.php).
 */
class SendDeadlineReminders extends Command
{
    protected $signature = 'speed:deadline-reminders';

    protected $description = 'Peringatan kepada pegawai bagi permohonan yang hampir tarikh akhir sasaran (hari bekerja)';

    public const TITLE = 'Tarikh Akhir Hampir';

    public function handle(): int
    {
        $sent = 0;

        $applications = Application::inProgress()
            ->whereNull('deadline_reminder_sent_at')
            ->with(['vendor', 'statusHistories', 'meeting'])
            ->orderBy('submitted_at')
            ->get()
            ->filter->isNearDeadline();

        foreach ($applications as $application) {
            $left = $application->daysRemaining();
            Notifier::toAdmins($application, self::TITLE,
                "Permohonan {$application->reference_no} (\"{$application->project_title}\") tinggal {$left} hari bekerja "
                . 'sebelum tarikh akhir sasaran ' . config('speed.target_days') . ' hari bekerja ('
                . $application->targetDate()->format('d/m/Y') . "). Status semasa: \"{$application->current_status->label()}\".");

            $application->forceFill(['deadline_reminder_sent_at' => now()])->save();
            $sent++;
        }

        $this->info($sent . ' peringatan tarikh akhir telah dihantar.');

        return self::SUCCESS;
    }
}
