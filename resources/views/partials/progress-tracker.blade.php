{{--
    3-stage progress tracker: 1 Dihantar · 2 Dalam Semakan · 3 Keputusan
    Stage 1 also covers the document check and "Tindakan Diperlukan" (shown in red).
--}}
@php
    use App\Enums\ApplicationStatus as S;
    $status = $application->current_status;
    $stage = $status->stage();
    $meeting = $application->meeting;
    $stages = [
        1 => [
            'label' => 'Dihantar',
            'icon' => $status === S::ActionRequired ? 'bi-exclamation-lg' : 'bi-send',
            'sub' => match ($status) {
                S::Submitted => 'Menunggu semakan dokumen',
                S::UnderReview => 'Dokumen sedang disemak',
                S::ActionRequired => 'Tindakan Diperlukan',
                default => $application->submitted_at?->format('d/m/Y'),
            },
            'color' => $status === S::ActionRequired ? 'danger' : 'orange',
        ],
        2 => [
            'label' => 'Dalam Semakan',
            'icon' => 'bi-calendar-check',
            'sub' => $meeting ? 'Mesyuarat ' . $meeting->meeting_at->format('d/m/Y') : 'Mesyuarat belum dijadualkan',
            'color' => 'orange',
        ],
        3 => [
            'label' => 'Keputusan',
            'icon' => $status === S::Rejected ? 'bi-x-lg' : 'bi-award',
            'sub' => $meeting?->result?->label() ?? ($status->isFinal() ? $status->label() : 'Selepas mesyuarat'),
            'color' => $status->isFinal() ? $status->color() : 'orange',
        ],
    ];
@endphp

@once
    @push('styles')
        <style>
            .ss-steps { display: flex; list-style: none; padding: 0; margin: 0; }
            .ss-steps li { flex: 1; text-align: center; position: relative; font-size: .9rem; color: var(--ss-muted); }
            .ss-steps li::before { content: ""; position: absolute; top: 19px; left: -50%; width: 100%; height: 3px; background: var(--ss-border); z-index: 0; }
            .ss-steps li:first-child::before { display: none; }
            .ss-steps li.done::before, .ss-steps li.current::before { background: var(--ss-navy); }
            .ss-steps .dot { position: relative; z-index: 1; width: 40px; height: 40px; border-radius: 50%; margin: 0 auto .4rem;
                display: flex; align-items: center; justify-content: center; background: #fff; border: 3px solid var(--ss-border); font-size: 1.05rem; }
            .ss-steps li.done .dot { background: var(--ss-navy); border-color: var(--ss-navy); color: #fff; }
            .ss-steps li.done, .ss-steps li.current { color: var(--ss-navy); font-weight: 600; }
            .ss-steps .sub { display: block; font-size: .75rem; font-weight: 400; color: var(--ss-muted); }
            .ss-steps li.current .sub.text-danger { color: var(--bs-danger) !important; font-weight: 600; }
            .ss-steps li.current .dot { color: #fff; }
            .ss-steps li.current .dot.c-orange { background: var(--ss-orange); border-color: var(--ss-orange); }
            .ss-steps li.current .dot.c-danger { background: var(--bs-danger); border-color: var(--bs-danger); }
            .ss-steps li.current .dot.c-success { background: var(--bs-success); border-color: var(--bs-success); }
            .ss-steps li.current .dot.c-dark { background: var(--bs-dark); border-color: var(--bs-dark); }
        </style>
    @endpush
@endonce

<div class="card mb-3">
    <div class="card-body py-4">
        <ol class="ss-steps">
            @foreach ($stages as $i => $s)
                @php $current = $i === $stage; @endphp
                <li class="{{ $current ? 'current' : ($i < $stage ? 'done' : '') }}">
                    <div class="dot {{ $current ? 'c-' . $s['color'] : '' }}">
                        <i class="bi {{ $i < $stage ? 'bi-check-lg' : $s['icon'] }}"></i>
                    </div>
                    {{ $s['label'] }}
                    @if ($i <= $stage)
                        <span class="sub {{ $current && $s['color'] === 'danger' ? 'text-danger' : '' }}">{{ $s['sub'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</div>
