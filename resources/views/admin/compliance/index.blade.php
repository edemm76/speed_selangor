@extends('layouts.app')

@section('title', 'Pematuhan Tempoh')

@php
    use App\Http\Controllers\Admin\ComplianceController;
    $target = config('speed.target_days');
    $months = [1 => 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
    $badges = [
        'met' => '<span class="badge bg-success"><i class="bi bi-check-lg"></i> Mematuhi</span>',
        'not_met' => '<span class="badge bg-danger"><i class="bi bi-x-lg"></i> Tidak Mematuhi</span>',
        'in_progress' => '<span class="badge bg-secondary-subtle text-secondary-emphasis">Dalam tempoh</span>',
        'near' => '<span class="badge bg-warning text-dark"><i class="bi bi-alarm"></i> Hampir tarikh akhir</span>',
        'overdue' => '<span class="badge bg-danger ss-blink"><i class="bi bi-exclamation-octagon"></i> Melebihi</span>',
    ];
    $active = array_filter($filters);
@endphp

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
        <div>
            <h1 class="h3 mb-0">Pematuhan Tempoh</h1>
            <p class="text-muted mb-0">
                Tempoh proses setiap fail berbanding sasaran {{ $target }} hari bekerja (dari tarikh terima hingga keputusan), untuk laporan ISO.
            </p>
        </div>
        <a href="{{ route('admin.compliance.index', $active + ['export' => 'csv']) }}" class="btn btn-outline-navy">
            <i class="bi bi-filetype-csv"></i> Muat Turun (Excel/CSV)
        </a>
    </div>

    {{-- Summary --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="text-muted small">Kadar Pematuhan</div>
                <div class="stat-value {{ ($summary['rate'] ?? 100) < 80 ? 'text-danger' : 'text-success' }}">{{ $summary['rate'] ?? '–' }}<span class="fs-6 fw-semibold">%</span></div>
                <div class="small text-muted">Daripada {{ $summary['decided'] }} fail yang telah diputuskan</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="text-muted small">Mematuhi</div>
                <div class="stat-value text-success">{{ $summary['met'] }}</div>
                <div class="small text-muted">Diputuskan dalam {{ $target }} hari bekerja</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="text-muted small">Tidak Mematuhi</div>
                <div class="stat-value {{ $summary['not_met'] ? 'text-danger' : '' }}">{{ $summary['not_met'] }}</div>
                <div class="small text-muted">Diputuskan selepas tarikh akhir</div>
            </div></div>
        </div>
        <div class="col">
            <div class="card stat-card h-100"><div class="card-body">
                <div class="text-muted small">Sedang Diproses</div>
                <div class="stat-value">{{ $summary['in_progress'] }}</div>
                <div class="small">
                    <span class="text-danger fw-semibold">{{ $summary['overdue'] }} melebihi</span> &middot;
                    <span class="text-warning-emphasis fw-semibold">{{ $summary['near'] }} hampir tarikh akhir</span>
                </div>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.compliance.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label for="zone" class="form-label small">Zon</label>
                    <select name="zone" id="zone" class="form-select">
                        <option value="">Semua zon</option>
                        @foreach (config('speed.zones') as $zone)
                            <option value="{{ $zone }}" @selected(($filters['zone'] ?? '') === $zone)>{{ $zone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="year" class="form-label small">Tahun terima</label>
                    <select name="year" id="year" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((int) ($filters['year'] ?? 0) === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="month" class="form-label small">Bulan terima</label>
                    <select name="month" id="month" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected((int) ($filters['month'] ?? 0) === $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="result" class="form-label small">Pematuhan</label>
                    <select name="result" id="result" class="form-select">
                        <option value="">Semua</option>
                        @foreach (ComplianceController::RESULTS as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['result'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel"></i> Tapis</button>
                    @if ($active)
                        <a href="{{ route('admin.compliance.index') }}" class="btn btn-outline-navy" title="Kosongkan penapis"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Bil.</th>
                        <th>No. Fail</th>
                        <th>Tajuk Projek / Pemohon</th>
                        <th>Zon</th>
                        <th>Tarikh Terima</th>
                        <th>Tarikh Akhir</th>
                        <th>Tarikh Keputusan</th>
                        <th class="text-center">Hari Bekerja</th>
                        <th class="pe-4">Pematuhan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr class="{{ in_array($r['result'], ['not_met', 'overdue'], true) ? 'table-danger' : ($r['result'] === 'near' ? 'table-warning' : '') }}">
                            <td class="ps-4">{{ $loop->iteration }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.applications.show', $r['app']) }}" class="fw-semibold text-decoration-none" style="color: var(--ss-navy);">{{ $r['reference_no'] }}</a>
                            </td>
                            <td>
                                {{ $r['title'] }}
                                <div class="text-muted">{{ $r['applicant'] }} &middot; {{ $r['lot'] }}</div>
                            </td>
                            <td class="text-nowrap">{{ $r['zone'] }}</td>
                            <td class="text-nowrap">{{ $r['received']->format('d/m/Y') }}</td>
                            <td class="text-nowrap">{{ $r['target_date']?->format('d/m/Y') }}</td>
                            <td class="text-nowrap">
                                @if ($r['decided'])
                                    {{ $r['decided']->format('d/m/Y') }}
                                    <div class="text-muted">{{ $r['decision'] }}</div>
                                @else
                                    <span class="text-muted">— ({{ $r['decision'] }})</span>
                                @endif
                            </td>
                            <td class="text-center fw-semibold {{ $r['days'] > $r['target'] ? 'text-danger' : '' }}">{{ $r['days'] }} / {{ $r['target'] }}</td>
                            <td class="pe-4 text-nowrap">{!! $badges[$r['result']] !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Tiada fail untuk penapis ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-muted mt-2 mb-0">
        Hari bekerja: Isnin hingga Jumaat, tidak termasuk cuti umum Selangor. Fail yang belum diputuskan dikira hingga hari ini.
    </p>
@endsection
