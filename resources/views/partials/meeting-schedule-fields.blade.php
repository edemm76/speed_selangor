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
    @php
        $pegawaiList = config('speed.pegawai');
        $chosen = old('officer_name', $m?->officer_name);
        $chosenPegawai = collect($pegawaiList)->firstWhere('name', $chosen);
    @endphp
    <div class="fw-semibold small text-uppercase text-muted mb-2">Pegawai Bertanggungjawab</div>
    <div class="row g-3 mb-3">
        <div class="col-12">
            <label for="officer_name" class="form-label">Nama Pegawai <span class="text-danger">*</span></label>
            <select name="officer_name" id="officer_name" class="form-select @error('officer_name') is-invalid @enderror">
                <option value="">— Pilih Pegawai —</option>
                @foreach ($pegawaiList as $p)
                    <option value="{{ $p['name'] }}" data-position="{{ $p['position'] }}" data-department="{{ $p['department'] }}"
                            @selected($chosen === $p['name'])>{{ $p['name'] }}</option>
                @endforeach
            </select>
            @error('officer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="officer_position" class="form-label">Jawatan</label>
            <input type="text" id="officer_position" value="{{ $chosenPegawai['position'] ?? '' }}" class="form-control bg-light"
                   readonly placeholder="Diisi automatik" aria-describedby="pegawai-help">
        </div>
        <div class="col-md-6">
            <label for="officer_department" class="form-label">Jabatan Pegawai</label>
            <input type="text" id="officer_department" value="{{ $chosenPegawai['department'] ?? '' }}" class="form-control bg-light"
                   readonly placeholder="Diisi automatik" aria-describedby="pegawai-help">
        </div>
        <div class="col-12 form-text mt-1" id="pegawai-help">Jawatan dan jabatan diisi secara automatik mengikut pegawai yang dipilih.</div>
    </div>

    @once
        @push('scripts')
            <script>
                // Choosing a Pegawai fills in the position and department
                (function () {
                    const select = document.getElementById('officer_name');
                    if (!select) return;
                    select.addEventListener('change', function () {
                        const opt = select.options[select.selectedIndex];
                        document.getElementById('officer_position').value = opt.dataset.position || '';
                        document.getElementById('officer_department').value = opt.dataset.department || '';
                    });
                })();
            </script>
        @endpush
    @endonce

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
