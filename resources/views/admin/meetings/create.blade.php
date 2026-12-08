@extends('layouts.app')

@php
    $vendor = $application->vendor;
    $meeting = $application->meeting;
    $selected = old('result');
@endphp

@section('title', 'Keputusan Mesyuarat ' . $application->reference_no)

@push('styles')
    <style>
        .ss-result { cursor: pointer; }
        .ss-result { transition: border-color .15s, background-color .15s; }
        .ss-result:hover { border-color: var(--ss-orange) !important; }
        .ss-result:has(input:checked) { border-color: var(--ss-orange) !important; background: var(--ss-soft); box-shadow: 0 0 0 .15rem rgba(var(--ss-accent-rgb), .15); }
        .ss-result .hint { font-size: .8rem; color: var(--ss-muted); }
    </style>
@endpush

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.applications.show', $application) }}" class="small text-decoration-none">
            <i class="bi bi-arrow-left"></i> {{ $application->reference_no }}
        </a>
        <h1 class="h3 mb-0 mt-1">Rekod Keputusan Mesyuarat</h1>
        <p class="text-muted mb-0">{{ $application->reference_no }} &middot; {{ $application->project_title }} &middot; {{ $vendor->displayName() }}</p>
    </div>

    @if ($meeting->meeting_at->isFuture())
        <div class="alert alert-warning small">
            <i class="bi bi-exclamation-triangle"></i>
            Mesyuarat ini dijadualkan pada <strong>{{ $meeting->when() }}</strong> (belum berlangsung).
            Rekod keputusan hanya selepas mesyuarat diadakan, atau <a href="{{ route('admin.meetings.reschedule', $application) }}">tukar tarikh mesyuarat</a>.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.meetings.store', $application) }}" id="meeting-form">
        @csrf
        <div class="row g-3 justify-content-center">
            <div class="col-lg-9 col-xl-8">
                {{-- 1. Meeting (from the schedule) --}}
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-calendar-check"></i> 1. Maklumat Mesyuarat</span>
                        <a href="{{ route('admin.meetings.reschedule', $application) }}" class="small fw-normal"><i class="bi bi-calendar-event"></i> Tukar tarikh</a>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="small text-muted">Mesyuarat</div>
                                <div class="fw-semibold">{{ $meeting->meeting_title }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Tarikh &amp; Masa</div>
                                <div class="fw-semibold">{{ $meeting->when() }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Jabatan</div>
                                <div>{{ $meeting->department }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="small text-muted">Pegawai Bertanggungjawab (Pelulus)</div>
                                <div class="fw-semibold">{{ $meeting->officer_name }}</div>
                                <div class="small text-muted">{{ $meeting->officer_position }}, {{ $meeting->officer_department }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Decision --}}
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-award"></i> 2. Keputusan <span class="text-danger">*</span></div>
                    <div class="card-body">
                        <div class="row g-2 mb-3" role="radiogroup" aria-label="Keputusan mesyuarat">
                            @foreach (\App\Enums\MeetingResult::cases() as $result)
                                <div class="col-md-4">
                                    <label class="ss-result border rounded-3 p-3 d-flex gap-2 align-items-start h-100">
                                        <input type="radio" name="result" value="{{ $result->value }}" class="form-check-input mt-1"
                                               @checked($selected === $result->value)>
                                        <span>
                                            {!! $result->badge() !!}
                                            <span class="hint d-block mt-1">
                                                @switch($result)
                                                    @case(\App\Enums\MeetingResult::Lulus) Diluluskan tanpa syarat. @break
                                                    @case(\App\Enums\MeetingResult::LulusDenganPindaan) Diluluskan, pemohon perlu membuat pindaan. @break
                                                    @default Tidak diluluskan. Sebab wajib dinyatakan.
                                                @endswitch
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('result') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                        <div id="box-amendments" @if ($selected !== 'lulus_pindaan') hidden @endif>
                            <label for="amendments" class="form-label">Pindaan yang Perlu Dibuat <span class="text-danger">*</span></label>
                            <textarea name="amendments" id="amendments" rows="3" maxlength="2000"
                                      class="form-control @error('amendments') is-invalid @enderror"
                                      placeholder="Contoh: Lebarkan jalan masuk kepada 12 meter.">{{ old('amendments') }}</textarea>
                            @error('amendments') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div id="box-reason" @if ($selected !== 'ditolak') hidden @endif>
                            <label for="reason" class="form-label">Sebab Penolakan <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" rows="3" maxlength="2000"
                                      class="form-control @error('reason') is-invalid @enderror"
                                      placeholder="Wajib dinyatakan supaya pemohon tahu mengapa permohonan ditolak.">{{ old('reason') }}</textarea>
                            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="form-check">
                            <input class="form-check-input @error('confirm') is-invalid @enderror" type="checkbox" name="confirm" id="confirm" value="1" @checked(old('confirm'))>
                            <label class="form-check-label small" for="confirm">
                                Saya mengesahkan keputusan ini tepat. Keputusan adalah muktamad dan pemohon akan dimaklumkan.
                            </label>
                        </div>
                        @error('confirm') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mt-3">
                            <a href="{{ route('admin.applications.show', $application) }}" class="btn btn-outline-navy">Batal</a>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Keputusan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Show the amendments box for "Lulus dengan Pindaan" and the reason box for "Ditolak"
        (function () {
            const boxA = document.getElementById('box-amendments');
            const boxR = document.getElementById('box-reason');
            function update() {
                const chosen = document.querySelector('input[name="result"]:checked');
                const value = chosen ? chosen.value : '';
                boxA.hidden = value !== 'lulus_pindaan';
                boxR.hidden = value !== 'ditolak';
                document.getElementById('amendments').required = value === 'lulus_pindaan';
                document.getElementById('reason').required = value === 'ditolak';
            }
            document.querySelectorAll('input[name="result"]').forEach(function (r) { r.addEventListener('change', update); });
            update();
        })();
    </script>
@endpush
