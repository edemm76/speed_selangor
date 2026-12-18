{{--
    Tempoh Proses: WORKING days since submission, against the Speed Selangor target (14 working days).
    Amber when only a few working days are left (reminder window), red + blinking when missed.
    $forOfficer = true shows the progress bar and the overdue warning (officer pages).
--}}
@php
    $days = $application->daysElapsed();
    $final = $application->current_status->isFinal();
    $target = config('speed.target_days');
    $overdue = $application->isOverdue();
    $near = $application->isNearDeadline();
    $targetDate = $application->targetDate();
    $percent = min(100, (int) round($days / max(1, $target) * 100));
    $forOfficer = $forOfficer ?? false;
@endphp
<div class="card mb-3 {{ $forOfficer && $overdue ? 'border-danger' : ($forOfficer && $near ? 'border-warning' : '') }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Tempoh Proses</span>
        @if ($forOfficer && $overdue)
            <span class="badge bg-danger ss-blink"><i class="bi bi-exclamation-octagon"></i> Melebihi {{ $target }} hari bekerja</span>
        @elseif ($forOfficer && $near)
            <span class="badge bg-warning text-dark"><i class="bi bi-alarm"></i> Hampir tarikh akhir</span>
        @endif
    </div>
    <div class="card-body">
        @if ($final)
            <div class="fs-3 fw-bold {{ $forOfficer ? ($days <= $target ? 'text-success' : 'text-danger') : '' }}">{{ $days }} <span class="fs-6">hari bekerja</span></div>
            <div class="small text-muted">
                Diselesaikan dalam {{ $days }} hari bekerja ({{ $application->submitted_at?->format('d/m/Y') }} – {{ $application->decidedAt()?->format('d/m/Y') }})
                @if ($forOfficer) &middot; {{ $days <= $target ? 'dalam' : 'melebihi' }} sasaran {{ $target }} hari bekerja @endif.
            </div>
        @else
            <div class="d-flex justify-content-between align-items-end">
                <div class="fs-3 fw-bold text-nowrap {{ $forOfficer && $overdue ? 'text-danger' : '' }}">{{ $days }} <span class="fs-6">hari bekerja</span></div>
                <div class="small text-muted mb-2 text-end">sasaran {{ $target }}</div>
            </div>
            @if ($forOfficer)
                <div class="progress my-2" role="progressbar" aria-label="Tempoh proses berbanding sasaran"
                     aria-valuenow="{{ $days }}" aria-valuemin="0" aria-valuemax="{{ $target }}" style="height: 8px">
                    <div class="progress-bar {{ $overdue ? 'bg-danger' : ($near || $percent >= 70 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $percent }}%"></div>
                </div>
                <div class="small {{ $overdue ? 'text-danger fw-semibold' : ($near ? 'text-warning-emphasis fw-semibold' : 'text-muted') }}">
                    @if ($overdue)
                        Lewat {{ abs($application->daysRemaining()) }} hari bekerja daripada sasaran. Sila ambil tindakan segera.
                    @else
                        Baki {{ $application->daysRemaining() }} hari bekerja sebelum sasaran.
                    @endif
                </div>
                <div class="small text-muted mt-1">
                    <i class="bi bi-calendar-event"></i> Tarikh akhir: <strong class="{{ $overdue ? 'text-danger' : '' }}">{{ $targetDate?->locale('ms')->translatedFormat('j M Y') }}</strong>
                    <span class="d-block">Dikira hari bekerja (Isnin–Jumaat, tidak termasuk cuti umum Selangor).</span>
                </div>
            @else
                <div class="small text-muted">Sejak dihantar pada {{ $application->submitted_at?->format('d/m/Y') }}.</div>
            @endif
        @endif
    </div>
</div>
