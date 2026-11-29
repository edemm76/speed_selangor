@extends('layouts.app')

@php $meeting = $application->meeting; @endphp

@section('title', 'Tukar Tarikh Mesyuarat ' . $application->reference_no)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.applications.show', $application) }}" class="small text-decoration-none">
            <i class="bi bi-arrow-left"></i> {{ $application->reference_no }}
        </a>
        <h1 class="h3 mb-0 mt-1">Tukar Tarikh Mesyuarat</h1>
        <p class="text-muted mb-0">{{ $application->reference_no }} &middot; {{ $application->project_title }} &middot; {{ $application->vendor->displayName() }}</p>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('admin.meetings.reschedule.update', $application) }}" class="card">
                @csrf
                @method('PUT')
                <div class="card-header">Tarikh &amp; Masa Baharu</div>
                <div class="card-body">
                    @include('partials.meeting-schedule-fields', ['meeting' => $meeting, 'only' => 'date'])

                    <label for="reason" class="form-label mt-3">Sebab Pertukaran <span class="text-muted small">(pilihan)</span></label>
                    <input type="text" name="reason" id="reason" maxlength="500" value="{{ old('reason') }}"
                           class="form-control @error('reason') is-invalid @enderror" placeholder="Contoh: Mesyuarat ditangguhkan kerana pengerusi bercuti">
                    @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Pemohon akan dimaklumkan tarikh baharu secara automatik.</div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.applications.show', $application) }}" class="btn btn-outline-navy">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-calendar-check"></i> Simpan Tarikh Baharu</button>
                </div>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Jadual Sekarang</div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt class="small text-muted fw-normal">Mesyuarat</dt>
                        <dd>{{ $meeting->meeting_title }}</dd>
                        <dt class="small text-muted fw-normal">Tarikh &amp; Masa</dt>
                        <dd>{{ $meeting->when() }}</dd>
                        <dt class="small text-muted fw-normal">Pegawai Bertanggungjawab</dt>
                        <dd class="mb-0">{{ $meeting->officer() }}</dd>
                    </dl>
                    @if ($meeting->reschedule_count)
                        <div class="small text-muted mt-2"><i class="bi bi-arrow-repeat"></i> Telah ditukar {{ $meeting->reschedule_count }} kali.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
