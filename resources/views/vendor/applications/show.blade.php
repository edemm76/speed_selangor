@extends('layouts.app')

@php
    $status = $application->current_status;
    $days = $application->daysElapsed();
    $decidedAt = $application->decidedAt();
    $meeting = $application->meeting;
    $latestNote = $application->verifications->first(); // newest officer verification
@endphp

@section('title', $application->reference_no)

@push('styles')
    <style>
        /* Status timeline */
        .ss-timeline { list-style: none; padding: 0; margin: 0; }
        .ss-timeline li { position: relative; padding: 0 0 1.25rem 1.6rem; }
        .ss-timeline li::before { content: ""; position: absolute; left: 6px; top: 6px; bottom: -6px; width: 2px; background: var(--ss-border); }
        .ss-timeline li:last-child { padding-bottom: 0; }
        .ss-timeline li:last-child::before { display: none; }
        .ss-timeline .tl-dot { position: absolute; left: 0; top: 4px; width: 14px; height: 14px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px var(--ss-border); }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
        <div>
            <a href="{{ route('vendor.applications.index') }}" class="small text-decoration-none">
                <i class="bi bi-arrow-left"></i> Permohonan Saya
            </a>
            <h1 class="h3 mb-0 mt-1">{{ $application->reference_no }}</h1>
            <p class="text-muted mb-0">{{ $application->project_title }}</p>
        </div>
        <div class="fs-5">{!! $status->badge() !!}</div>
    </div>

    {{-- Officer's request when more information is needed --}}
    @if ($status === \App\Enums\ApplicationStatus::ActionRequired)
        <div class="alert alert-danger">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill"></i> Tindakan diperlukan daripada anda</div>
            <div class="mt-1">{{ $latestNote?->notes ?? 'Pegawai memerlukan maklumat tambahan.' }}</div>
            <a href="{{ route('vendor.applications.resubmit', $application) }}" class="btn btn-danger btn-sm mt-2">
                <i class="bi bi-pencil-square"></i> Kemas Kini &amp; Hantar Semula
            </a>
        </div>
    @elseif ($application->isResubmitted())
        <div class="alert alert-info">
            <i class="bi bi-arrow-repeat"></i> Permohonan anda telah <strong>dihantar semula</strong> dan sedang menunggu semakan pegawai.
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Submitted)
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-send-check"></i> Permohonan telah dihantar</div>
            <div class="mt-1">
                Permohonan anda diterima pada {{ $application->submitted_at?->format('d/m/Y, h:i A') }} dan sedang <strong>menunggu pegawai memulakan semakan dokumen</strong>.
                Tiada tindakan diperlukan daripada anda buat masa ini.
            </div>
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::UnderReview)
        @php $reviewStart = $application->statusHistories->where('status', \App\Enums\ApplicationStatus::UnderReview)->last(); @endphp
        <div class="alert alert-info">
            <div class="fw-semibold"><i class="bi bi-search"></i> Dokumen sedang disemak</div>
            <div class="mt-1">
                Pegawai{{ $reviewStart?->admin ? ' (' . $reviewStart->admin->name . ')' : '' }} sedang menyemak maklumat dan dokumen anda
                sejak {{ $reviewStart?->created_at?->format('d/m/Y') }}.
                Jika lengkap, pegawai akan melantik Pegawai Bertanggungjawab dan menjadualkan mesyuarat (<strong>Dalam Semakan</strong>).
                Jika ada kekurangan, anda akan diminta mengemas kini permohonan.
            </div>
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Scheduled && $meeting)
        <div class="alert alert-primary">
            <i class="bi bi-calendar-check"></i> Dokumen anda telah disahkan lengkap. Permohonan anda <strong>Dalam Semakan</strong>
            dan akan dibawa ke <strong>{{ $meeting->meeting_title }}</strong> pada <strong>{{ $meeting->when() }}</strong>.
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Approved)
        <div class="alert alert-success">
            <i class="bi bi-award-fill"></i> Tahniah! Permohonan anda telah
            <strong>{{ $meeting?->result === \App\Enums\MeetingResult::LulusDenganPindaan ? 'diluluskan dengan pindaan' : 'diluluskan' }}</strong>
            pada {{ ($meeting?->meeting_at ?? $decidedAt)?->format('d/m/Y') }}.
            @if ($meeting?->amendments)
                Sila rujuk pindaan yang diperlukan di bawah.
            @endif
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Rejected)
        <div class="alert alert-danger">
            <i class="bi bi-x-circle-fill"></i> Permohonan anda telah <strong>ditolak</strong>
            pada {{ ($meeting?->meeting_at ?? $decidedAt)?->format('d/m/Y') }}.
            <div class="mt-1"><strong>Sebab:</strong> {{ $meeting?->reason ?? $application->statusHistories->last()?->remarks }}</div>
        </div>
    @endif

    @include('partials.progress-tracker', ['application' => $application])

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- Stage 2 / 3: meeting details, then the decision --}}
            @if ($meeting)
                @include('partials.meeting', ['meeting' => $meeting, 'forOfficer' => false])
            @endif

            {{-- Stage 1: what the applicant sent --}}
            <div class="card mb-3">
                <div class="card-header">Maklumat Permohonan</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">No. Fail</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $application->reference_no }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Jenis Permit</dt>
                        <dd class="col-sm-8">{{ $application->permit_type->label() }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Tajuk Projek</dt>
                        <dd class="col-sm-8">{{ $application->project_title }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Keterangan Projek</dt>
                        <dd class="col-sm-8" style="white-space: pre-line">{{ $application->project_description ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">No. Lot / Mukim</dt>
                        <dd class="col-sm-8">{{ $application->lotLine() }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Alamat Tapak</dt>
                        <dd class="col-sm-8" style="white-space: pre-line">{{ $application->site_address }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Lokasi Tapak</dt>
                        <dd class="col-sm-8">@include('partials.site-map', ['application' => $application])</dd>

                        <dt class="col-sm-4 text-muted fw-normal">Tarikh Dihantar</dt>
                        <dd class="col-sm-8 mb-0">{{ $application->submitted_at?->format('d/m/Y, h:i A') }}</dd>
                    </dl>
                </div>
            </div>

            {{-- Documents --}}
            <div class="card mb-3">
                <div class="card-header">Dokumen Sokongan</div>
                <ul class="list-group list-group-flush">
                    @foreach ($application->permit_type->requiredDocuments() as $type => $label)
                        @php $doc = $application->documentFor($type); @endphp
                        <li class="list-group-item d-flex flex-column flex-sm-row justify-content-between gap-1 py-3">
                            <span>{{ $label }}</span>
                            @if ($doc)
                                <span class="small">
                                    <i class="bi bi-file-earmark-text text-success"></i>
                                    <a href="{{ route('vendor.applications.document', [$application, $doc]) }}"
                                       target="_blank" rel="noopener">{{ $doc->file_name }}</a>
                                    <span class="text-muted">&middot; {{ $doc->uploaded_at?->format('d/m/Y') }}</span>
                                    @if ($application->isDocumentUpdated($doc))
                                        <span class="badge bg-info-subtle text-info-emphasis">Dikemas kini</span>
                                    @endif
                                </span>
                            @else
                                <span class="small text-muted"><i class="bi bi-dash-circle"></i> Tiada fail</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="col-lg-4">
            @include('partials.processing-time', ['application' => $application])

            {{-- Status timeline (newest first) --}}
            <div class="card mb-3">
                <div class="card-header">Sejarah Status</div>
                <div class="card-body">
                    <ul class="ss-timeline">
                        @foreach ($application->statusHistories->reverse() as $history)
                            <li>
                                <span class="tl-dot bg-{{ $history->status->color() }}"></span>
                                <div class="d-flex justify-content-between gap-2">
                                    {!! $history->status->badge() !!}
                                    <span class="small text-muted text-nowrap">{{ $history->created_at->format('d/m/Y, h:i A') }}</span>
                                </div>
                                @if ($history->remarks)
                                    <div class="mt-1">{{ $history->remarks }}</div>
                                @endif
                                <div class="small text-muted">{{ $history->actorName() }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection