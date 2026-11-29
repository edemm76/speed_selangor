{{-- Tempoh Proses: days since submission (stops at the final decision) --}}
@php $days = $application->daysElapsed(); $final = $application->current_status->isFinal(); @endphp
<div class="card mb-3">
    <div class="card-header">Tempoh Proses</div>
    <div class="card-body">
        <div class="fs-3 fw-bold">{{ $days }} hari</div>
        <div class="small text-muted">
            @if ($final)
                Diselesaikan dalam {{ $days }} hari ({{ $application->submitted_at?->format('d/m/Y') }} – {{ $application->decidedAt()?->format('d/m/Y') }}).
            @else
                Sejak dihantar pada {{ $application->submitted_at?->format('d/m/Y') }}.
            @endif
        </div>
    </div>
</div>
