@extends('layouts.app')

@section('title', 'Semakan Permohonan')

@php
    $isMeetingTab = $tab === 'scheduled';
    $tabs = [
        'pending' => ['Perlu Disemak', 'bi-inbox'],
        'new' => ['Baharu', 'bi-stars'],
        'resubmitted' => ['Dihantar Semula', 'bi-arrow-repeat'],
        'waiting_vendor' => ['Menunggu Pemohon', 'bi-hourglass-split'],
        'scheduled' => ['Mesyuarat Dijadualkan', 'bi-calendar-check'],
    ];
@endphp

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-0">Semakan Permohonan</h1>
        <p class="text-muted mb-0">
            Semak dokumen permohonan, lantik Pegawai Bertanggungjawab dan jadualkan mesyuarat. Permohonan paling lama dipaparkan di atas.
        </p>
    </div>

    {{-- Zone filter (client feedback) --}}
    <form method="GET" action="{{ route('admin.verifications.index') }}" class="d-flex align-items-center gap-2 mb-3" style="max-width: 320px;">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label for="zone" class="small text-muted text-nowrap">Zon</label>
        <select name="zone" id="zone" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua zon</option>
            @foreach (config('speed.zones') as $z)
                <option value="{{ $z }}" @selected($zone === $z)>{{ $z }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-sm btn-outline-navy">Tapis</button></noscript>
    </form>

    {{-- Queue tabs --}}
    <ul class="nav nav-pills ss-tabs mb-3">
        @foreach ($tabs as $key => [$label, $icon])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('admin.verifications.index', array_filter(['tab' => $key, 'zone' => $zone])) }}">
                    <i class="bi {{ $icon }}"></i> {{ $label }} <span class="badge">{{ $counts[$key] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($tab === 'waiting_vendor')
        <p class="small text-muted"><i class="bi bi-info-circle"></i> Permohonan ini sedang menunggu pemohon mengemukakan maklumat tambahan. Ia akan kembali ke tab <strong>Dihantar Semula</strong> apabila pemohon menghantar semula.</p>
    @elseif ($isMeetingTab)
        <p class="small text-muted"><i class="bi bi-info-circle"></i> Dokumen telah disahkan dan mesyuarat telah dijadualkan (mesyuarat paling hampir di atas). Selepas mesyuarat, klik <strong>Rekod Keputusan</strong> (Lulus / Lulus dengan Pindaan / Ditolak).</p>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">No. Fail</th>
                        <th>Pemohon</th>
                        <th>Tajuk Projek</th>
                        <th>Zon</th>
                        <th>{{ $isMeetingTab ? 'Mesyuarat' : 'Tempoh' }}</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $app)
                        @php
                            $status = $app->current_status;
                            $resubmitted = $app->isResubmitted();
                        @endphp
                        <tr>
                            <td class="ps-4 text-nowrap fw-semibold">
                                <a href="{{ route('admin.applications.show', $app) }}" class="text-decoration-none" style="color: var(--ss-navy);">{{ $app->reference_no }}</a>
                            </td>
                            <td>
                                {{ $app->vendor->displayName() }}
                                <div class="small text-muted">{{ $app->vendor->applicant_type->label() }}</div>
                            </td>
                            <td>
                                {{ $app->project_title }}
                                <div class="small text-muted">{{ $app->lotLine() }}</div>
                            </td>
                            <td class="small text-nowrap">{{ $app->zone ?: '—' }}</td>
                            <td class="small">
                                @if ($app->meeting && $status === \App\Enums\ApplicationStatus::Scheduled)
                                    @php $m = $app->meeting; @endphp
                                    <div class="text-nowrap fw-semibold {{ $m->isPastWithoutDecision() ? 'text-danger' : '' }}">
                                        <i class="bi bi-calendar-event"></i> {{ $m->meeting_at->format('d/m/Y, g:i a') }}
                                    </div>
                                    <div class="text-muted">{{ $m->officer_name }}</div>
                                    @if ($m->isPastWithoutDecision())
                                        <div class="text-danger">Mesyuarat telah berlalu, sila rekod keputusan</div>
                                    @endif
                                @elseif ($app->isOverdue())
                                    <span class="text-nowrap text-danger fw-semibold"><i class="bi bi-exclamation-octagon ss-blink"></i> {{ $app->daysElapsed() }} / {{ config('speed.target_days') }} hari bekerja</span>
                                @elseif ($app->isNearDeadline())
                                    <span class="text-nowrap text-warning-emphasis fw-semibold"><i class="bi bi-alarm"></i> {{ $app->daysElapsed() }} / {{ config('speed.target_days') }} hari bekerja</span>
                                    <div class="small text-warning-emphasis">Tarikh akhir {{ $app->targetDate()->format('d/m/Y') }}</div>
                                @else
                                    <span class="text-nowrap">{{ $app->daysElapsed() }} / {{ config('speed.target_days') }} hari bekerja</span>
                                @endif
                                @if ($app->isOverdue() && $app->meeting && $status === \App\Enums\ApplicationStatus::Scheduled)
                                    <div class="text-danger small"><i class="bi bi-exclamation-octagon"></i> Melebihi {{ config('speed.target_days') }} hari bekerja ({{ $app->daysElapsed() }} hari bekerja)</div>
                                @endif
                            </td>
                            <td>
                                {!! $status->badge() !!}
                                @if ($resubmitted)
                                    <div><span class="badge bg-warning-subtle text-warning-emphasis mt-1"><i class="bi bi-arrow-repeat"></i> Dihantar semula</span></div>
                                @endif
                            </td>
                            <td class="text-end pe-4 text-nowrap">
                                @if ($status === \App\Enums\ApplicationStatus::Submitted)
                                    {{-- Start the review: status becomes "Semakan Dokumen" --}}
                                    <form method="POST" action="{{ route('admin.verifications.start', $app) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-play-fill"></i> Mula Semak</button>
                                    </form>
                                @elseif ($status === \App\Enums\ApplicationStatus::UnderReview)
                                    <a href="{{ route('admin.verifications.show', $app) }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-clipboard-check"></i> Semak
                                    </a>
                                @elseif ($status === \App\Enums\ApplicationStatus::Scheduled)
                                    <a href="{{ route('admin.meetings.reschedule', $app) }}" class="btn btn-outline-navy btn-sm" title="Tukar tarikh mesyuarat" aria-label="Tukar tarikh mesyuarat {{ $app->reference_no }}">
                                        <i class="bi bi-calendar-event"></i>
                                    </a>
                                    <a href="{{ route('admin.meetings.create', $app) }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-award"></i> Rekod Keputusan
                                    </a>
                                @else
                                    <a href="{{ route('admin.applications.show', $app) }}" class="btn btn-outline-navy btn-sm">
                                        Lihat <i class="bi bi-chevron-right"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-check2-all fs-2 d-block mb-2"></i>
                                Tiada permohonan dalam senarai ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($applications->hasPages())
        <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <span class="small text-muted">
                Memaparkan {{ $applications->firstItem() }}–{{ $applications->lastItem() }} daripada {{ $applications->total() }} permohonan
            </span>
            {{ $applications->links() }}
        </div>
    @endif
@endsection
