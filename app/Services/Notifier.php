<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Administrator;
use App\Models\Application;
use App\Models\Notification;

/**
 * SSMS-UC-500 Manage Notification: creates the notifications.
 * One row in `notifications` (title + message) and one row per receiver in
 * `user_notifications` (who received it, which application, read or not).
 */
class Notifier
{
    /**
     * Called by Application::changeStatus() for every status change.
     * $adminId = null means the applicant made the change.
     */
    public static function statusChanged(Application $application, ApplicationStatus $status, ?string $remarks, ?int $adminId): void
    {
        $ref = $application->reference_no;
        $vendorName = $application->vendor->displayName();

        // ---- Changes made by the applicant -> tell the officers ----
        if ($adminId === null) {
            if ($status === ApplicationStatus::Submitted) {
                self::toAdmins($application, 'Permohonan Baharu',
                    "Permohonan baharu {$ref} ({$application->permit_type->label()}) telah dihantar oleh {$vendorName}. Sila mulakan semakan.");
                self::toVendor($application, 'Permohonan Berjaya Dihantar',
                    "Permohonan {$ref} bagi \"{$application->project_title}\" telah berjaya dihantar. Anda akan dimaklumkan setiap kali status permohonan dikemas kini.");
            } elseif ($status === ApplicationStatus::UnderReview) {
                self::toAdmins($application, 'Permohonan Dihantar Semula',
                    "Permohonan {$ref} telah dikemas kini dan dihantar semula oleh {$vendorName}. Sila semak semula di menu Semakan.");
            }

            return;
        }

        $meeting = $application->meeting;

        // ---- Documents verified, Pegawai appointed and meeting scheduled ----
        if ($status === ApplicationStatus::Scheduled && $meeting) {
            self::toVendor($application, 'Mesyuarat Dijadualkan', self::scheduleMessage($application, $meeting,
                "Dokumen permohonan {$ref} (\"{$application->project_title}\") telah disemak dan disahkan lengkap. "
                . 'Permohonan anda kini Dalam Semakan dan akan dibawa ke mesyuarat berikut:'));

            return;
        }

        // ---- Final decision from the committee meeting -> full details to the applicant ----
        if ($status->isFinal() && $meeting?->isDecided()) {
            $title = match ($meeting->result) {
                \App\Enums\MeetingResult::Lulus => 'Permohonan Diluluskan',
                \App\Enums\MeetingResult::LulusDenganPindaan => 'Permohonan Diluluskan dengan Pindaan',
                \App\Enums\MeetingResult::Ditolak => 'Permohonan Ditolak',
            };

            $message = "Keputusan bagi permohonan {$ref} (\"{$application->project_title}\") telah dibuat dalam "
                . "{$meeting->meeting_title} pada {$meeting->meeting_at->format('d/m/Y')}.\n\n"
                . "Keputusan: {$meeting->result->label()}\n"
                . "Jabatan: {$meeting->department}\n"
                . "Pegawai Bertanggungjawab: {$meeting->officer()}\n"
                . "Diputuskan oleh: {$meeting->approver()}";

            if ($meeting->amendments) {
                $message .= "\n\nPindaan yang perlu dibuat: {$meeting->amendments}";
            }
            if ($meeting->reason) {
                $message .= "\n\nSebab penolakan: {$meeting->reason}";
            }
            $message .= "\n\nRingkasan minit dan fail minit mesyuarat boleh dilihat pada halaman permohonan.";

            self::toVendor($application, $title, $message);

            return;
        }

        // ---- Changes made by an officer -> tell the applicant ----
        $title = match ($status) {
            ApplicationStatus::UnderReview => 'Dokumen Sedang Disemak',
            ApplicationStatus::ActionRequired => 'Tindakan Diperlukan',
            ApplicationStatus::Approved => 'Permohonan Diluluskan',
            ApplicationStatus::Rejected => 'Permohonan Ditolak',
            default => 'Status Permohonan Dikemas Kini',
        };

        $message = "Status permohonan {$ref} (\"{$application->project_title}\") telah dikemas kini kepada \"{$status->label()}\".";

        $message .= match ($status) {
            ApplicationStatus::ActionRequired => ' Sila kemas kini permohonan dan hantar semula secepat mungkin.',
            ApplicationStatus::Approved => ' Tahniah!',
            default => '',
        };

        if ($remarks) {
            $message .= "\n\nCatatan pegawai: {$remarks}";
        }

        self::toVendor($application, $title, $message);
    }

    /** The officer changed the meeting date/time -> tell the applicant again */
    public static function meetingRescheduled(Application $application, \App\Models\Meeting $meeting, string $oldWhen): void
    {
        self::toVendor($application, 'Tarikh Mesyuarat Ditukar', self::scheduleMessage($application, $meeting,
            "Tarikh mesyuarat bagi permohonan {$application->reference_no} (\"{$application->project_title}\") telah ditukar "
            . "(sebelum ini: {$oldWhen}). Butiran terkini:"));
    }

    /** Meeting details block used in the applicant's notifications */
    private static function scheduleMessage(Application $application, \App\Models\Meeting $meeting, string $intro): string
    {
        return $intro . "\n\n"
            . "Mesyuarat: {$meeting->meeting_title}\n"
            . "Tarikh & masa: {$meeting->when()}\n"
            . "Jabatan: {$meeting->department}\n"
            . "Pegawai Bertanggungjawab: {$meeting->officer()}\n\n"
            . 'Anda akan dimaklumkan sebaik sahaja keputusan mesyuarat dibuat.';
    }

    /** Send one notification to the applicant who owns the application */
    public static function toVendor(Application $application, string $title, string $message): Notification
    {
        $notification = Notification::create([
            'title' => $title,
            'message' => $message,
            'target_type' => 'vendor',
        ]);

        $notification->recipients()->create([
            'vendor_id' => $application->vendor_id,
            'application_id' => $application->application_id,
        ]);

        return $notification;
    }

    /** Send one notification to every officer */
    public static function toAdmins(Application $application, string $title, string $message): Notification
    {
        $notification = Notification::create([
            'title' => $title,
            'message' => $message,
            'target_type' => 'admin',
        ]);

        foreach (Administrator::pluck('admin_id') as $adminId) {
            $notification->recipients()->create([
                'admin_id' => $adminId,
                'application_id' => $application->application_id,
            ]);
        }

        return $notification;
    }
}
