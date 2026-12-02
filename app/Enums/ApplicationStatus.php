<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case ActionRequired = 'action_required';
    case Scheduled = 'scheduled';   // documents verified, officer appointed, meeting scheduled
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** Malay label shown in the UI */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Dihantar',
            self::UnderReview => 'Semakan Dokumen',
            self::ActionRequired => 'Tindakan Diperlukan',
            self::Scheduled => 'Dalam Semakan',
            self::Approved => 'Diluluskan',
            self::Rejected => 'Ditolak',
        };
    }

    /** Bootstrap colour used for the status badge */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'warning',
            self::UnderReview => 'info',
            self::ActionRequired => 'danger',
            self::Scheduled => 'primary',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    /** Ready-to-use HTML badge, e.g. {!! $status->badge() !!} */
    public function badge(): string
    {
        $text = in_array($this, [self::Submitted, self::UnderReview]) ? ' text-dark' : '';

        return '<span class="badge bg-' . $this->color() . $text . '">' . e($this->label()) . '</span>';
    }

    /** Final decision made (the processing time stops counting) */
    public function isFinal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected]);
    }

    /** Vendor can still edit the application in these statuses */
    public function isEditableByVendor(): bool
    {
        return in_array($this, [self::Draft, self::ActionRequired]);
    }

    /**
     * Statuses an officer may choose in the "Kemas Kini Status" panel (SSMS-UC-300 officer part).
     * - "Tindakan Diperlukan" and "Dalam Semakan" (meeting scheduled) are only set through
     *   the verification checklist (Semakan menu), so the checklist can never be skipped.
     * - "Diluluskan" / "Ditolak" after verification are only set by recording the
     *   committee meeting decision (Rekod Keputusan Mesyuarat).
     * - The officer may still reject early (e.g. not complying), with a compulsory reason.
     */
    public function nextForOfficer(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected],
            self::UnderReview => [self::Rejected],
            self::ActionRequired => [self::UnderReview, self::Rejected],
            default => [],
        };
    }

    /** Short explanation shown next to each choice in the officer's status form */
    public function officerHint(): string
    {
        return match ($this) {
            self::UnderReview => 'Mula / sambung semakan permohonan',
            self::ActionRequired => 'Minta pemohon kemukakan maklumat atau dokumen tambahan',
            self::Scheduled => 'Dokumen lengkap, pegawai dilantik dan mesyuarat dijadualkan',
            self::Approved => 'Luluskan permohonan (keputusan muktamad)',
            self::Rejected => 'Tolak permohonan (keputusan muktamad)',
            default => '',
        };
    }

    /** The officer must write a remark for these (the applicant needs to know why) */
    public function needsRemarks(): bool
    {
        return in_array($this, [self::ActionRequired, self::Rejected]);
    }

    /**
     * Stage of the applicant's 3-stage tracker:
     * 1 Dihantar (submitted, documents being checked, Tindakan Diperlukan),
     * 2 Dalam Semakan (meeting scheduled), 3 Keputusan (final decision). 0 = draft.
     */
    public function stage(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::Submitted, self::UnderReview, self::ActionRequired => 1,
            self::Scheduled => 2,
            self::Approved, self::Rejected => 3,
        };
    }

    /**
     * Groups shown to the applicant (dashboard cards and Permohonan Saya tabs).
     * key => [label, statuses, colour]
     */
    public static function vendorGroups(): array
    {
        return [
            'submitted' => ['Dihantar', [self::Submitted, self::UnderReview], 'warning'],
            'action_required' => ['Tindakan Diperlukan', [self::ActionRequired], 'danger'],
            'scheduled' => ['Dalam Semakan', [self::Scheduled], 'primary'],
            'decided' => ['Keputusan', [self::Approved, self::Rejected], 'success'],
            'draft' => ['Draf', [self::Draft], 'secondary'],
        ];
    }

    /** ['draft' => 'Draf', ...] for dropdowns */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $s) => [$s->value => $s->label()])
            ->all();
    }
}