{{--
    Pegawai Bertanggungjawab + meeting schedule (used in "Sahkan & Jadualkan Mesyuarat" and "Tukar Tarikh Mesyuarat").
    $meeting = existing App\Models\Meeting (or null for a new schedule)
    $only    = 'date' shows only the date/time fields (reschedule)
--}}
@php
    $m = $meeting ?? null;
    $only = $only ?? null;
    $at = $m?->meeting_at;
@endphp

@if ($only !== 'date')
    <div class="fw-semibold small text-uppercase text-muted mb-2">Pegawai Bertanggungjawab</div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="officer_name" class="form-label">Nama Pegawai <span class="text-danger">*</span></label>
            <input type="text" name="officer_name" id="officer_name" maxlength="255"
                   value="{{ old('officer_name', $m?->officer_name) }}"
                   class="form-control @error('officer_name') is-invalid @enderror" placeholder="Contoh: Encik Hafiz bin Omar">
            @error('officer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="officer_position" class="form-label">Jawatan <span class="text-danger">*</span></label>
            <input type="text" name="officer_position" id="officer_position" maxlength="255"
                   value="{{ old('officer_position', $m?->officer_position) }}"
                   class="form-control @error('officer_position') is-invalid @enderror" placeholder="Contoh: {{ config('speed.meeting.officer_position_example') }}">
            @error('officer_position') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
            <label for="officer_department" class="form-label">Jabatan Pegawai <span class="text-danger">*</span></label>
            <input type="text" name="officer_department" id="officer_department" maxlength="255"
                   value="{{ old('officer_department', $m?->officer_department ?? config('speed.meeting.department')) }}"
                   class="form-control @error('officer_department') is-invalid @enderror">
            @error('officer_department') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="fw-semibold small text-uppercase text-muted mb-2">Mesyuarat</div>
    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <label for="meeting_title" class="form-label">Nama / Bil. Mesyuarat <span class="text-danger">*</span></label>
            <input type="text" name="meeting_title" id="meeting_title" maxlength="255"
                   value="{{ old('meeting_title', $m?->meeting_title) }}"
                   class="form-control @error('meeting_title') is-invalid @enderror" placeholder="Contoh: {{ config('speed.meeting.title_example') }}">
            @error('meeting_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-5">
            <label for="department" class="form-label">Jabatan Mengendalikan <span class="text-danger">*</span></label>
            <input type="text" name="department" id="department" maxlength="255"
                   value="{{ old('department', $m?->department ?? config('speed.meeting.department')) }}"
                   class="form-control @error('department') is-invalid @enderror">
            @error('department') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
@endif

{{-- Date: the browser shows a pop-up calendar (month, year, day). Time: a time picker. --}}
<div class="row g-3">
    <div class="col-sm-7">
        <label for="meeting_date" class="form-label">Tarikh Mesyuarat <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
            <input type="date" name="meeting_date" id="meeting_date" min="{{ now()->toDateString() }}"
                   value="{{ old('meeting_date', $at?->toDateString()) }}"
                   class="form-control ss-picker @error('meeting_date') is-invalid @enderror">
            @error('meeting_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="form-text">Klik kotak untuk membuka kalendar.</div>
    </div>
    <div class="col-sm-5">
        <label for="meeting_time" class="form-label">Masa <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-clock"></i></span>
            <input type="time" name="meeting_time" id="meeting_time" step="900"
                   value="{{ old('meeting_time', $at?->format('H:i') ?? '10:00') }}"
                   class="form-control ss-picker @error('meeting_time') is-invalid @enderror">
            @error('meeting_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            // Open the calendar / time picker when the box itself is clicked (not only the small icon)
            document.querySelectorAll('.ss-picker').forEach(function (el) {
                el.addEventListener('click', function () { try { el.showPicker(); } catch (e) {} });
            });
        </script>
    @endpush
@endonce
