{{--
    Tempoh Proses: days since submission, against the Speed Selangor target (14 days).
    $forOfficer = true shows the progress bar and the overdue warning (officer pages).
--}}
@php
    $days = $application->daysElapsed();
    $final = $application->current_status->isFinal();
    $target = config('speed.target_days');
    $overdue = $application->isOverdue();
    $percent = min(100, (int) round($days / max(1, $target) * 100));
    $forOfficer = $forOfficer ?? false;
@endphp
<div class="card mb-3 {{ $forOfficer && $overdue ? 'border-danger' : '' }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Tempoh Proses</span>
        @if ($forOfficer && $overdue)
            <span class="badge bg-danger"><i class="bi bi-exclamation-octagon"></i> Melebihi {{ $target }} hari</span>
        @endif
    </div>
    <div class="card-body">
        @if ($final)
            <div class="fs-3 fw-bold {{ $forOfficer ? ($days <= $target ? 'text-success' : 'text-danger') : '' }}">{{ $days }} hari</div>
            <div class="small text-muted">
                Diselesaikan dalam {{ $days }} hari ({{ $application->submitted_at?->format('d/m/Y') }} – {{ $application->decidedAt()?->format('d/m/Y') }})
                @if ($forOfficer) &middot; {{ $days <= $target ? 'dalam' : 'melebihi' }} sasaran {{ $target }} hari @endif.
            </div>
        @else
            <div class="d-flex justify-content-between align-items-end">
                <div class="fs-3 fw-bold {{ $forOfficer && $overdue ? 'text-danger' : '' }}">{{ $days }} hari</div>
                <div class="small text-muted mb-2">sasaran {{ $target }} hari</div>
            </div>
            @if ($forOfficer)
                <div class="progress my-2" role="progressbar" aria-label="Tempoh proses berbanding sasaran"
                     aria-valuenow="{{ $days }}" aria-valuemin="0" aria-valuemax="{{ $target }}" style="height: 8px">
                    <div class="progress-bar {{ $overdue ? 'bg-danger' : ($percent >= 70 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $percent }}%"></div>
                </div>
                <div class="small {{ $overdue ? 'text-danger fw-semibold' : 'text-muted' }}">
                    @if ($overdue)
                        Lewat {{ abs($application->daysRemaining()) }} hari daripada sasaran. Sila ambil tindakan segera.
                    @else
                        Baki {{ $application->daysRemaining() }} hari sebelum sasaran.
                    @endif
                </div>
            @else
                <div class="small text-muted">Sejak dihantar pada {{ $application->submitted_at?->format('d/m/Y') }}.</div>
            @endif
        @endif
    </div>
</div>
