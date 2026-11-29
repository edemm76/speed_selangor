<?php

namespace App\Models;

use App\Enums\MeetingResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Committee meeting of one application: the appointed Pegawai and schedule (part 1)
 * and, after the meeting, the decision (part 2).
 */
class Meeting extends Model
{
    protected $table = 'meetings';
    protected $primaryKey = 'meeting_id';

    protected $fillable = [
        'application_id',
        'officer_name',
        'officer_position',
        'officer_department',
        'meeting_title',
        'meeting_at',
        'department',
        'reschedule_count',
        'scheduled_by_admin_id',
        'result',
        'reason',
        'amendments',
        'approver_name',
        'approver_position',
        'minutes_summary',
        'minutes_file_name',
        'minutes_file_path',
        'decided_at',
        'recorded_by_admin_id',
        'reminder_sent_at',
        'overdue_alert_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'meeting_at' => 'datetime',
            'decided_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'overdue_alert_sent_at' => 'datetime',
            'result' => MeetingResult::class,
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_id', 'application_id');
    }

    /** Officer who scheduled the meeting in the system */
    public function scheduledBy(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'scheduled_by_admin_id', 'admin_id');
    }

    /** Officer who recorded the decision in the system */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'recorded_by_admin_id', 'admin_id');
    }

    /** Meetings still waiting for a decision */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('result');
    }

    public function isDecided(): bool
    {
        return $this->result !== null;
    }

    /** The meeting date/time has passed but no decision is recorded yet */
    public function isPastWithoutDecision(): bool
    {
        return ! $this->isDecided() && $this->meeting_at->isPast();
    }

    /** "Encik Hafiz bin Omar (Penolong Pegawai Perancang Bandar, Jabatan Perancang Bandar)" */
    public function officer(): string
    {
        return $this->officer_name . ' (' . $this->officer_position . ', ' . $this->officer_department . ')';
    }

    /** "Dato' Hj. Kamal (Pengerusi JK OSC)" */
    public function approver(): string
    {
        return $this->approver_name . ' (' . $this->approver_position . ')';
    }

    /** "Khamis, 3 Disember 2026, 10:00 pagi" */
    public function when(): string
    {
        return $this->meeting_at->locale('ms')->translatedFormat('l, j F Y, g:i a');
    }

    /** Text used in the status history when the meeting is scheduled */
    public function scheduleLine(): string
    {
        return 'Dokumen lengkap dan disahkan. Pegawai Bertanggungjawab: ' . $this->officer() . '. '
            . $this->meeting_title . ' dijadualkan pada ' . $this->when() . ' (' . $this->department . ').';
    }

    /** Text used in the status history and the applicant's notification for the decision */
    public function summaryLine(): string
    {
        $line = $this->meeting_title . ' (' . $this->meeting_at->format('d/m/Y') . ', ' . $this->department . '): '
            . $this->result->label() . '. Diputuskan oleh ' . $this->approver() . '.';

        if ($this->result === MeetingResult::LulusDenganPindaan) {
            $line .= ' Pindaan diperlukan: ' . $this->amendments;
        } elseif ($this->result === MeetingResult::Ditolak) {
            $line .= ' Sebab: ' . $this->reason;
        }

        return $line;
    }
}
