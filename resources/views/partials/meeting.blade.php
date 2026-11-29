{{--
    Committee meeting card: appointed Pegawai + schedule, and the decision once recorded.
    Used on the officer's and the applicant's application pages.
    Needs: $meeting (App\Models\Meeting), $forOfficer (true = officer links + who recorded it)
--}}
@php $decided = $meeting->isDecided(); @endphp
<div class="card mb-3 {{ $decided ? 'border-' . $meeting->result->color() : 'border-primary' }}" id="meeting">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi {{ $decided ? 'bi-award' : 'bi-calendar-check' }}"></i> {{ $decided ? 'Keputusan Mesyuarat' : 'Mesyuarat Dijadualkan' }}</span>
        @if ($decided)
            {!! $meeting->result->badge() !!}
        @elseif ($meeting->isPastWithoutDecision())
            <span class="badge bg-danger">Keputusan belum direkod</span>
        @else
            <span class="badge bg-primary">{{ $meeting->meeting_at->locale('ms')->diffForHumans() }}</span>
        @endif
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4 text-muted fw-normal">Mesyuarat</dt>
            <dd class="col-sm-8 fw-semibold">{{ $meeting->meeting_title }}</dd>

            <dt class="col-sm-4 text-muted fw-normal">Tarikh &amp; Masa</dt>
            <dd class="col-sm-8">
                {{ $meeting->when() }}
                @if ($meeting->reschedule_count)
                    <div class="small text-muted"><i class="bi bi-arrow-repeat"></i> Tarikh telah ditukar {{ $meeting->reschedule_count }} kali</div>
                @endif
            </dd>

            <dt class="col-sm-4 text-muted fw-normal">Jabatan</dt>
            <dd class="col-sm-8">{{ $meeting->department }}</dd>

            <dt class="col-sm-4 text-muted fw-normal">Pegawai Bertanggungjawab</dt>
            <dd class="col-sm-8 {{ $decided ? '' : 'mb-0' }}">
                {{ $meeting->officer_name }}
                <div class="small text-muted">{{ $meeting->officer_position }}, {{ $meeting->officer_department }}</div>
            </dd>

            @if ($decided)
                <dt class="col-sm-4 text-muted fw-normal">Keputusan</dt>
                <dd class="col-sm-8">{!! $meeting->result->badge() !!}</dd>

                <dt class="col-sm-4 text-muted fw-normal">Diputuskan Oleh</dt>
                <dd class="col-sm-8">{{ $meeting->approver_name }}<div class="small text-muted">{{ $meeting->approver_position }}</div></dd>

                @if ($meeting->amendments)
                    <dt class="col-sm-4 text-muted fw-normal">Pindaan Diperlukan</dt>
                    <dd class="col-sm-8">
                        <div class="alert alert-warning py-2 mb-0" style="white-space: pre-line">{{ $meeting->amendments }}</div>
                    </dd>
                @endif

                @if ($meeting->reason)
                    <dt class="col-sm-4 text-muted fw-normal">Sebab Penolakan</dt>
                    <dd class="col-sm-8">
                        <div class="alert alert-secondary py-2 mb-0" style="white-space: pre-line">{{ $meeting->reason }}</div>
                    </dd>
                @endif

                <dt class="col-sm-4 text-muted fw-normal">Ringkasan Minit</dt>
                <dd class="col-sm-8" style="white-space: pre-line">{{ $meeting->minutes_summary }}</dd>

                <dt class="col-sm-4 text-muted fw-normal">Minit Mesyuarat</dt>
                <dd class="col-sm-8 {{ $forOfficer ? '' : 'mb-0' }}">
                    @if ($meeting->minutes_file_path)
                        <a href="{{ $forOfficer ? route('admin.meetings.minutes', $meeting->application_id) : route('vendor.applications.minutes', $meeting->application_id) }}"
                           class="btn btn-sm btn-outline-navy" target="_blank" rel="noopener">
                            <i class="bi bi-file-earmark-pdf"></i> Muat Turun Minit Mesyuarat
                        </a>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </dd>

                @if ($forOfficer)
                    <dt class="col-sm-4 text-muted fw-normal">Direkod Oleh</dt>
                    <dd class="col-sm-8 mb-0 small text-muted">
                        {{ $meeting->recordedBy?->name ?? '—' }} &middot; {{ $meeting->decided_at?->format('d/m/Y, h:i A') }}
                    </dd>
                @endif
            @endif
        </dl>
    </div>
    @if ($forOfficer && ! $decided)
        <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
            <a href="{{ route('admin.meetings.reschedule', $meeting->application_id) }}" class="btn btn-sm btn-outline-navy">
                <i class="bi bi-calendar-event"></i> Tukar Tarikh Mesyuarat
            </a>
            <a href="{{ route('admin.meetings.create', $meeting->application_id) }}" class="btn btn-sm btn-primary">
                <i class="bi bi-award"></i> Rekod Keputusan
            </a>
        </div>
    @endif
</div>
