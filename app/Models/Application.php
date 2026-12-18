<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\PermitType;
use App\Support\WorkingDays;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    protected $table = 'applications';
    protected $primaryKey = 'application_id';

    protected $fillable = [
        'vendor_id',
        'reference_no',
        'permit_type',
        'project_title',
        'project_description',
        'site_address',
        'lot_no',
        'mukim',
        'zone',
        'latitude',
        'longitude',
        'current_status',
        'submitted_at',
        'deadline_reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'permit_type' => PermitType::class,
            'current_status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'deadline_reminder_sent_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /* ---------------- Relationships ---------------- */

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'vendor_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'application_id', 'application_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class, 'application_id', 'application_id')
            ->orderBy('created_at')
            ->orderBy('status_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class, 'application_id', 'application_id')
            ->latest('created_at');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'application_id', 'application_id')
            ->latest('generated_at');
    }

    /** Committee meeting: appointed Pegawai + schedule, then the decision */
    public function meeting(): HasOne
    {
        return $this->hasOne(Meeting::class, 'application_id', 'application_id');
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'application_id', 'application_id');
    }

    /* ---------------- Scopes ---------------- */

    /** Everything except drafts (what admins should see) */
    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where('current_status', '!=', ApplicationStatus::Draft->value);
    }

    /** Still being processed (not draft, not approved/rejected) */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->whereNotIn('current_status', [
            ApplicationStatus::Draft->value,
            ApplicationStatus::Approved->value,
            ApplicationStatus::Rejected->value,
        ]);
    }

    /** In progress and older than the Speed Selangor target (default 14 days) */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->inProgress()
            ->where('submitted_at', '<', WorkingDays::overdueCutoff(config('speed.target_days')));
    }

    /**
     * Under review again because the applicant resubmitted after "Tindakan Diperlukan":
     * the latest status history row was made by the applicant (no officer ID).
     */
    public function scopeResubmitted(Builder $query): Builder
    {
        return $query->where('current_status', ApplicationStatus::UnderReview->value)
            ->whereRaw('(select h.updated_by_admin_id from application_status_histories h
                         where h.application_id = applications.application_id
                         order by h.created_at desc, h.status_id desc limit 1) is null');
    }

    /* ---------------- Helpers ---------------- */

    /** Next file number (No. Fail), e.g. MPKS/0001 (running number) */
    public static function generateReferenceNo(): string
    {
        $prefix = config('speed.reference_prefix') . '/';

        $last = static::where('reference_no', 'like', $prefix . '%')
            ->orderByDesc('reference_no')
            ->value('reference_no');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Change the status AND write a row to application_status_histories.
     * Use this everywhere instead of updating current_status directly.
     * $adminId = null means the vendor made the change.
     * It also sends the notifications (see App\Services\Notifier).
     */
    public function changeStatus(ApplicationStatus $status, ?string $remarks = null, ?int $adminId = null): ApplicationStatusHistory
    {
        $this->current_status = $status;
        $this->save();

        $history = $this->statusHistories()->create([
            'status' => $status->value,
            'remarks' => $remarks,
            'updated_by_admin_id' => $adminId,
        ]);

        // [SSMS-UC-500] every status change automatically notifies the other party
        \App\Services\Notifier::statusChanged($this, $status, $remarks, $adminId);

        return $history;
    }

    /**
     * When the final decision (approved / rejected) was made, or null if not decided yet.
     * Uses the status history, so it also works for applications from the seeder.
     */
    public function decidedAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->current_status->isFinal()) {
            return null;
        }

        return $this->statusHistories
            ->where('status', $this->current_status)
            ->last()?->created_at;
    }

    /** Working days since submission (0 for drafts). Stops counting once a decision is made. */
    public function daysElapsed(): int
    {
        if (! $this->submitted_at) {
            return 0;
        }

        return WorkingDays::between($this->submitted_at, $this->decidedAt() ?? now());
    }

    /** Documents this application needs (companies also upload the SSM company information) */
    public function requiredDocuments(): array
    {
        return $this->permit_type->requiredDocuments((bool) $this->vendor?->isCompany());
    }

    /** "Lot 3388, Mukim Jeram" (or "—" when not filled in) */
    public function lotLine(): string
    {
        $parts = array_filter([$this->lot_no, $this->mukim ? 'Mukim ' . $this->mukim : null]);

        return $parts ? implode(', ', $parts) : '—';
    }

    /** Target date: the last working day to decide within the Speed Selangor target */
    public function targetDate(): ?\Illuminate\Support\Carbon
    {
        return $this->submitted_at ? WorkingDays::add($this->submitted_at, config('speed.target_days')) : null;
    }

    /** Still in progress and only a few working days left (reminder window, default 2) */
    public function isNearDeadline(): bool
    {
        return $this->submitted_at !== null
            && ! $this->current_status->isFinal()
            && $this->current_status !== ApplicationStatus::Draft
            && $this->daysRemaining() >= 0
            && $this->daysRemaining() <= config('speed.reminder_days_before');
    }

    /** Days left before the target (negative = overdue) */
    public function daysRemaining(): int
    {
        return config('speed.target_days') - $this->daysElapsed();
    }

    /** Still not decided and past the Speed Selangor target */
    public function isOverdue(): bool
    {
        return $this->submitted_at !== null
            && ! $this->current_status->isFinal()
            && $this->current_status !== ApplicationStatus::Draft
            && $this->daysElapsed() > config('speed.target_days');
    }

    /**
     * File movement record ("Rekod Perjalanan Fail"), like the checklist on the cover of the
     * paper file: one row per step with the date (null = not reached yet) and a short detail.
     * Used in the application report and the Kertas Permohonan KM.
     */
    public function fileTrail(): array
    {
        $h = $this->statusHistories;
        $dates = fn ($rows) => $rows->map(fn ($r) => $r->created_at->format('d/m/Y'))->implode(', ');

        $submitted = $h->firstWhere('status', ApplicationStatus::Submitted);
        $review = $h->first(fn ($r) => $r->status === ApplicationStatus::UnderReview && $r->updated_by_admin_id !== null);
        $requests = $h->where('status', ApplicationStatus::ActionRequired);
        $resubmits = $h->filter(fn ($r) => $r->status === ApplicationStatus::UnderReview && $r->updated_by_admin_id === null);
        $scheduled = $h->firstWhere('status', ApplicationStatus::Scheduled);
        $meeting = $this->meeting;
        $decided = $meeting?->isDecided() ? ($meeting->decided_at ?? $this->decidedAt()) : $this->decidedAt();

        return [
            ['Tarikh Terima Permohonan', ($submitted?->created_at ?? $this->submitted_at)?->format('d/m/Y'), $this->reference_no],
            ['Semakan Dokumen Dimulakan', $review?->created_at?->format('d/m/Y'), $review?->admin?->name],
            ['Arahan Bertulis (Maklumat Tambahan Diminta)', $requests->isEmpty() ? null : $dates($requests),
                $requests->isEmpty() ? 'Tiada' : $requests->count() . ' kali'],
            ['Dokumen Dihantar Semula oleh Pemohon', $resubmits->isEmpty() ? null : $dates($resubmits),
                $resubmits->isEmpty() ? 'Tiada' : $resubmits->count() . ' kali'],
            ['Dokumen Disahkan & Pegawai Bertanggungjawab Dilantik', $scheduled?->created_at?->format('d/m/Y'), $meeting?->officer_name],
            ['Mesyuarat', $meeting?->meeting_at?->format('d/m/Y'), $meeting?->meeting_title],
            ['Tarikh Keputusan (Lulus / Tidak)', $decided?->format('d/m/Y'),
                $meeting?->result?->label() ?? ($this->current_status->isFinal() ? $this->current_status->label() : null)],
        ];
    }

    /** When the officer last asked for more information (null if never) */
    public function actionRequestedAt(): ?\Illuminate\Support\Carbon
    {
        return $this->verifications
            ->firstWhere('decision', ApplicationStatus::ActionRequired)?->created_at;
    }

    /** True when the applicant has resubmitted and the officer has not acted yet */
    public function isResubmitted(): bool
    {
        $latest = $this->statusHistories->last();

        return $this->current_status === ApplicationStatus::UnderReview
            && $latest !== null
            && $latest->updated_by_admin_id === null
            && $latest->status === ApplicationStatus::UnderReview;
    }

    /** True when this document was uploaded again after the officer's last request */
    public function isDocumentUpdated(ApplicationDocument $document): bool
    {
        $requestedAt = $this->actionRequestedAt();

        return $requestedAt !== null && $document->uploaded_at?->gt($requestedAt);
    }

    /** The uploaded document of one type (e.g. 'geran_tanah'), or null */
    public function documentFor(string $type): ?ApplicationDocument
    {
        return $this->documents->firstWhere('document_type', $type);
    }

    /**
     * Required documents (for this permit type) that are not uploaded yet.
     * Returns ['geran_tanah' => 'Salinan Geran Tanah', ...]. Empty = complete.
     */
    public function missingDocuments(): array
    {
        $uploaded = $this->documents->pluck('document_type')->all();

        return array_diff_key($this->requiredDocuments(), array_flip($uploaded));
    }
}