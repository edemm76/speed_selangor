@extends('layouts.app')

@php
    $status = $application->current_status;
    $days = $application->daysElapsed();
    $decidedAt = $application->decidedAt();
    $latestNote = $application->verifications->first(); // newest officer verification
    $vendor = $application->vendor;
    $choices = $status->nextForOfficer();
    $selectedStatus = old('status');
    $meeting = $application->meeting;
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
        /* Status choices in the officer's form */
        .ss-status-choice { cursor: pointer; }
        .ss-status-choice:has(input:checked) { border-color: var(--ss-orange) !important; background: #fff5f1; }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
        <div>
            <a href="{{ route('admin.applications.index') }}" class="small text-decoration-none">
                <i class="bi bi-arrow-left"></i> Senarai Permohonan
            </a>
            <h1 class="h3 mb-0 mt-1">{{ $application->reference_no }}</h1>
            <p class="text-muted mb-0">{{ $application->project_title }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($application->zone)
                <span class="badge rounded-pill text-bg-light border"><i class="bi bi-geo"></i> {{ $application->zone }}</span>
            @endif
            <span class="fs-5">{!! $status->badge() !!}</span>
            @if ($status === \App\Enums\ApplicationStatus::Submitted)
                <form method="POST" action="{{ route('admin.verifications.start', $application) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-play-fill"></i> Mula Semak</button>
                </form>
            @elseif ($status === \App\Enums\ApplicationStatus::UnderReview)
                <a href="{{ route('admin.verifications.show', $application) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-clipboard-check"></i> Buka Semakan
                </a>
            @elseif ($status === \App\Enums\ApplicationStatus::Scheduled)
                <a href="{{ route('admin.meetings.reschedule', $application) }}" class="btn btn-outline-navy btn-sm">
                    <i class="bi bi-calendar-event"></i> Tukar Tarikh
                </a>
                <a href="{{ route('admin.meetings.create', $application) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-award"></i> Rekod Keputusan
                </a>
            @endif
        </div>
    </div>

    {{-- 14-day target warning (shown together with any other message) --}}
    @if ($application->isOverdue())
        <div class="alert alert-danger d-flex gap-2 align-items-start">
            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
            <div>
                <strong>Melebihi sasaran {{ config('speed.target_days') }} hari bekerja.</strong>
                Permohonan ini telah {{ $application->daysElapsed() }} hari bekerja sejak dihantar
                (lewat {{ abs($application->daysRemaining()) }} hari bekerja) dan masih berstatus "{{ $status->label() }}". Sila ambil tindakan segera.
            </div>
        </div>
    @endif

    @if ($application->isResubmitted())
        <div class="alert alert-warning">
            <i class="bi bi-arrow-repeat"></i> Pemohon telah <strong>menghantar semula</strong> permohonan ini pada
            {{ $application->statusHistories->last()->created_at->format('d/m/Y, h:i A') }}.
            Sila <a href="{{ route('admin.verifications.show', $application) }}" class="alert-link">buka semakan</a> untuk menyemak pembetulan.
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Scheduled && $meeting?->isPastWithoutDecision())
        <div class="alert alert-danger">
            <i class="bi bi-alarm"></i> {{ $meeting->meeting_title }} telah diadakan pada {{ $meeting->when() }}, tetapi keputusan belum direkod.
            Sila klik <a href="{{ route('admin.meetings.create', $application) }}" class="alert-link">Rekod Keputusan</a>.
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::Scheduled)
        <div class="alert alert-primary">
            <i class="bi bi-calendar-check"></i> Mesyuarat dijadualkan pada <strong>{{ $meeting?->when() }}</strong>.
            Selepas mesyuarat, klik <a href="{{ route('admin.meetings.create', $application) }}" class="alert-link">Rekod Keputusan</a>.
        </div>
    @elseif ($status === \App\Enums\ApplicationStatus::ActionRequired)
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-split"></i> Menunggu tindakan pemohon.
            Catatan terakhir: <strong>{{ $latestNote?->notes ?? '—' }}</strong>
        </div>
    @endif

    @include('partials.progress-tracker', ['application' => $application])

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- Applicant --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <span>Maklumat Pemohon</span>
                    <a href="{{ route('admin.vendors.show', $vendor) }}" class="small fw-normal">Lihat profil pemohon <i class="bi bi-chevron-right"></i></a>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">Nama</dt>
                        <dd class="col-sm-8 fw-semibold">
                            {{ $vendor->displayName() }}
                            @unless ($vendor->isActive())
                                {!! $vendor->status->badge() !!}
                            @endunless
                        </dd>

                        <dt class="col-sm-4 text-muted fw-normal">Jenis Pemohon</dt>
                        <dd class="col-sm-8">{{ $vendor->applicant_type->label() }}</dd>

                        @if ($vendor->isCompany())
                            <dt class="col-sm-4 text-muted fw-normal">Pegawai Dihubungi</dt>
                            <dd class="col-sm-8">{{ $vendor->pic_name }}</dd>
                        @endif

                        <dt class="col-sm-4 text-muted fw-normal">{{ $vendor->isCompany() ? 'No. SSM' : 'No. KP' }}</dt>
                        <dd class="col-sm-8">{{ $vendor->identityNo() }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">E-mel</dt>
                        <dd class="col-sm-8"><a href="mailto:{{ $vendor->email }}">{{ $vendor->email }}</a></dd>

                        <dt class="col-sm-4 text-muted fw-normal">No. Telefon</dt>
                        <dd class="col-sm-8 mb-0">{{ $vendor->no_phone ?: '—' }}</dd>
                    </dl>
                </div>
            </div>

            {{-- Application details --}}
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

            @if ($meeting)
                @include('partials.meeting', ['meeting' => $meeting, 'forOfficer' => true])
            @endif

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
                                    <a href="{{ route('admin.applications.document', [$application, $doc]) }}"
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
            {{-- Status update --}}
            <div class="card mb-3" id="kemaskini-status">
                <div class="card-header">Kemas Kini Status</div>
                <div class="card-body">
                    @if ($choices)
                        <form method="POST" action="{{ route('admin.applications.status', $application) }}" id="status-form">
                            @csrf
                            @method('PATCH')

                            <div class="d-grid gap-2 mb-3">
                                @foreach ($choices as $choice)
                                    <label class="ss-status-choice border rounded-3 p-2 d-flex gap-2 align-items-start">
                                        <input type="radio" name="status" value="{{ $choice->value }}" class="form-check-input mt-1"
                                               data-label="{{ $choice->label() }}" data-needs-remarks="{{ $choice->needsRemarks() ? 1 : 0 }}"
                                               @checked($selectedStatus === $choice->value)>
                                        <span>
                                            {!! $choice->badge() !!}
                                            <small class="d-block text-muted mt-1">{{ $choice->officerHint() }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('status') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                            <label for="remarks" class="form-label">
                                Catatan <span class="text-muted small" id="remarks-hint">(pilihan)</span>
                            </label>
                            <textarea name="remarks" id="remarks" rows="3" maxlength="1000"
                                      class="form-control @error('remarks') is-invalid @enderror"
                                      placeholder="Catatan ini akan dilihat oleh pemohon">{{ old('remarks') }}</textarea>
                            @error('remarks') <div class="invalid-feedback">{{ $message }}</div> @enderror

                            <button type="button" class="btn btn-primary w-100 mt-3" id="status-submit" disabled
                                    data-bs-toggle="modal" data-bs-target="#modal-status">
                                <i class="bi bi-check2-circle"></i> Kemas Kini Status
                            </button>
                        </form>
                    @elseif ($status === \App\Enums\ApplicationStatus::Scheduled)
                        <p class="small mb-3">
                            Mesyuarat telah dijadualkan. Selepas mesyuarat, rekod keputusan mesyuarat.
                        </p>
                        <a href="{{ route('admin.meetings.create', $application) }}" class="btn btn-primary w-100">
                            <i class="bi bi-award"></i> Rekod Keputusan
                        </a>
                        <a href="{{ route('admin.meetings.reschedule', $application) }}" class="btn btn-outline-navy w-100 mt-2">
                            <i class="bi bi-calendar-event"></i> Tukar Tarikh Mesyuarat
                        </a>
                    @else
                        <p class="text-muted small mb-0">
                            <i class="bi bi-lock"></i>
                            Permohonan ini telah {{ strtolower($status->label()) }}. Status tidak boleh diubah lagi.
                        </p>
                    @endif

                    @if ($status === \App\Enums\ApplicationStatus::UnderReview)
                        <p class="small text-muted mt-3 mb-0">
                            <i class="bi bi-info-circle"></i> Untuk <strong>Sahkan &amp; Jadualkan Mesyuarat</strong> atau <strong>Minta Maklumat Tambahan</strong>,
                            gunakan <a href="{{ route('admin.verifications.show', $application) }}">halaman semakan</a> (senarai semak wajib).
                        </p>
                    @endif
                </div>
            </div>

            {{-- Zone of the application (client feedback: files are handled by zone) --}}
            <div class="card mb-3" id="zon">
                <div class="card-header">Zon</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.applications.zone', $application) }}" class="d-flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="zone" class="form-select form-select-sm" aria-label="Zon permohonan">
                            <option value="">— Belum ditetapkan —</option>
                            @foreach (config('speed.zones') as $zone)
                                <option value="{{ $zone }}" @selected($application->zone === $zone)>{{ $zone }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-navy text-nowrap">Simpan</button>
                    </form>
                    <div class="form-text">{{ $application->lotLine() }}</div>
                </div>
            </div>

            {{-- SSMS-UC-600: PDF report (each generated report is kept) --}}
            <div class="card mb-3" id="laporan">
                <div class="card-header">Laporan</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.store', $application) }}" target="_blank">
                        @csrf
                        <button type="submit" class="btn btn-outline-navy w-100">
                            <i class="bi bi-file-earmark-pdf"></i> Muat Turun Laporan (PDF)
                        </button>
                    </form>
                    <div class="form-text">Laporan dibuka dalam tab baharu dan boleh dimuat turun atau dicetak.</div>

                    {{-- Documents filled in by the system from the application and meeting data --}}
                    @if ($application->meeting)
                        <div class="small fw-semibold mt-3 mb-1">Dokumen mesyuarat</div>
                        <a href="{{ route('admin.applications.kertas', $application) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary w-100 mb-2">
                            <i class="bi bi-file-earmark-text"></i> Kertas Permohonan KM (PDF)
                        </a>
                        @if ($application->meeting->isDecided() && $application->current_status->isFinal())
                            <a href="{{ route('admin.applications.letter', $application) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="bi bi-envelope-paper"></i> Surat Keputusan (PDF)
                            </a>
                        @endif
                    @endif

                    @if ($application->reports->isNotEmpty())
                        <div class="small fw-semibold mt-3 mb-1">Laporan yang pernah dijana</div>
                        <ul class="list-unstyled small mb-0">
                            @foreach ($application->reports->take(5) as $report)
                                <li class="d-flex justify-content-between gap-2 py-1 border-top">
                                    <a href="{{ route('admin.reports.show', $report) }}" target="_blank" rel="noopener">
                                        <i class="bi bi-file-earmark-pdf"></i> {{ $report->generated_at->format('d/m/Y, h:i A') }}
                                    </a>
                                    <span class="text-muted text-truncate">{{ $report->admin?->name }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($application->reports->count() > 5)
                            <div class="small text-muted mt-1">+ {{ $application->reports->count() - 5 }} laporan lain</div>
                        @endif
                    @endif
                </div>
            </div>

            @include('partials.processing-time', ['application' => $application, 'forOfficer' => true])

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

    {{-- Confirm status change --}}
    @if ($choices)
        <div class="modal fade" id="modal-status" tabindex="-1" aria-labelledby="modal-status-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-status-title">Sahkan perubahan status</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Tukar status <strong>{{ $application->reference_no }}</strong> daripada
                        <strong>{{ $status->label() }}</strong> kepada <strong data-role="new-status"></strong>?
                        <div class="small text-muted mt-2" data-role="final-warning" hidden>
                            <i class="bi bi-exclamation-triangle"></i> Ini keputusan muktamad dan tidak boleh diubah selepas ini.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-navy" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" form="status-form" class="btn btn-primary">Ya, Kemas Kini</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @if ($choices)
        <script>
            (function () {
                const form = document.getElementById('status-form');
                const button = document.getElementById('status-submit');
                const remarks = document.getElementById('remarks');
                const hint = document.getElementById('remarks-hint');
                const modal = document.getElementById('modal-status');

                // Enable the button once a status is chosen; remarks become required for some statuses
                function update() {
                    const chosen = form.querySelector('input[name="status"]:checked');
                    button.disabled = !chosen;
                    const needs = chosen && chosen.dataset.needsRemarks === '1';
                    remarks.required = needs;
                    hint.textContent = needs ? '(wajib)' : '(pilihan)';
                    hint.classList.toggle('text-danger', needs);
                }
                form.querySelectorAll('input[name="status"]').forEach(function (r) { r.addEventListener('change', update); });
                update();

                // Fill in the confirmation pop-up; stop if a required remark is empty
                modal.addEventListener('show.bs.modal', function (event) {
                    if (!form.reportValidity()) { event.preventDefault(); return; }
                    const chosen = form.querySelector('input[name="status"]:checked');
                    modal.querySelector('[data-role="new-status"]').textContent = chosen.dataset.label;
                    modal.querySelector('[data-role="final-warning"]').hidden = !['approved', 'rejected'].includes(chosen.value);
                });
            })();
        </script>
    @endif
@endpush