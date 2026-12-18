{{--
    Kertas Permohonan Kebenaran Merancang: the paper for the committee meeting, rendered by DomPDF.
    Sections 1–5 are filled in from the system. Section 6 (meeting decision) is filled in by the
    system once the decision is recorded; before that it has empty boxes and lines to write on.
--}}
@php
    use App\Enums\ApplicationStatus;
    use App\Enums\MeetingResult;
    $vendor = $application->vendor;
    $meeting = $application->meeting;
    $result = $meeting->result;
    $site = trim(preg_replace('/\s+/', ' ', $application->site_address));
    $box = fn (bool $ticked) => $ticked ? '&#9745;' : '&#9744;';
    $requests = $application->verifications->where('decision', ApplicationStatus::ActionRequired)->sortBy('created_at');
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Kertas Permohonan KM {{ $application->reference_no }}</title>
    <style>
        @page { margin: 40px 45px 60px 45px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #111; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .muted { color: #555; }
        .title { font-size: 13px; font-weight: bold; text-align: center; margin: 4px 0 2px; }
        .subtitle { text-align: center; color: #333; margin-bottom: 8px; }
        .meta td { border: 1px solid #111; padding: 4px 6px; }
        .meta td.l { width: 26%; background: #eee; font-weight: bold; }
        .project { border: 1px solid #111; padding: 6px 8px; margin: 10px 0 4px; font-weight: bold; text-transform: uppercase; text-align: justify; }
        h2 { font-size: 10.5px; margin: 14px 0 5px; }
        .kv td { padding: 2px 4px; vertical-align: top; }
        .kv td.n { width: 30px; }
        .kv td.k { width: 32%; }
        .kv td.c { width: 8px; }
        .grid th { background: #eee; border: 1px solid #111; padding: 4px 5px; text-align: left; }
        .grid td { border: 1px solid #111; padding: 4px 5px; vertical-align: top; }
        .center { text-align: center; }
        .check { font-family: "DejaVu Sans", sans-serif; font-size: 13px; }
        .line { border-bottom: 1px dotted #555; height: 18px; }
        .sign td { width: 50%; vertical-align: top; padding-top: 4px; }
        .foot { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 7.5px; color: #555; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="foot">
        Kertas ini dijana oleh {{ config('speed.full_name') }} pada {{ $generatedAt->format('d/m/Y, h:i A') }} oleh {{ $admin->name }}.
        Bahagian 1–5 diisi secara automatik daripada sistem.
    </div>

    <table>
        <tr>
            @if ($logo)
                <td style="width: 60px;"><img src="{{ $logo }}" style="height: 48px;"></td>
            @endif
            <td>
                <div style="font-size: 12px; font-weight: bold;">{{ strtoupper(config('speed.council')) }}</div>
                <div class="muted">{{ $meeting->department }}</div>
            </td>
            <td style="text-align: right; font-weight: bold;">{{ $meeting->meeting_title }}</td>
        </tr>
    </table>
    <div style="border-top: 2px solid #111; margin: 6px 0 8px;"></div>

    <div class="title">KERTAS PERMOHONAN KEBENARAN MERANCANG</div>
    <div class="subtitle">Untuk pertimbangan {{ $meeting->meeting_title }}</div>

    <table class="meta">
        <tr><td class="l">No. Fail</td><td>{{ $application->reference_no }}</td></tr>
        <tr><td class="l">Tarikh &amp; Masa Mesyuarat</td><td>{{ $meeting->when() }}</td></tr>
        <tr><td class="l">Pegawai Bertanggungjawab</td><td>{{ $meeting->officer() }}</td></tr>
    </table>

    <div class="project">
        Permohonan {{ $application->permit_type->label() }} bagi {{ $application->project_title }} di {{ $site }}<br>
        Untuk: {{ $vendor->displayName() }}
    </div>

    {{-- 1.0 Applicant and site --}}
    <h2>1.0 BUTIR-BUTIR PERMOHONAN</h2>
    @php $n = 0; @endphp
    <table class="kv">
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Tarikh Permohonan</td><td class="c">:</td><td>{{ $application->submitted_at?->locale('ms')->translatedFormat('j F Y') }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">No. Fail</td><td class="c">:</td><td>{{ $application->reference_no }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Jenis Permohonan</td><td class="c">:</td><td>{{ $application->permit_type->label() }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Pemohon</td><td class="c">:</td><td>{{ $vendor->displayName() }} ({{ $vendor->applicant_type->label() }})</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">{{ $vendor->isCompany() ? 'No. Pendaftaran (SSM)' : 'No. Kad Pengenalan' }}</td><td class="c">:</td><td>{{ $vendor->identityNo() ?: '-' }}</td></tr>
        @if ($vendor->isCompany())
            <tr><td class="n">1.{{ ++$n }}</td><td class="k">Pegawai Untuk Dihubungi</td><td class="c">:</td><td>{{ $vendor->pic_name ?: '-' }}</td></tr>
        @endif
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Alamat Pemohon</td><td class="c">:</td><td>{{ $vendor->address ?: '-' }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">No. Telefon / E-mel</td><td class="c">:</td><td>{{ $vendor->no_phone ?: '-' }} / {{ $vendor->email }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">No. Lot / Mukim</td><td class="c">:</td><td>{{ $application->lotLine() }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Zon</td><td class="c">:</td><td>{{ $application->zone ?: '-' }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Lokasi Tapak</td><td class="c">:</td><td>{{ $site }}</td></tr>
        <tr><td class="n">1.{{ ++$n }}</td><td class="k">Koordinat Tapak</td><td class="c">:</td>
            <td>{{ $application->latitude && $application->longitude ? $application->latitude . ', ' . $application->longitude : '-' }}</td></tr>
    </table>

    {{-- 2.0 Proposal --}}
    <h2>2.0 CADANGAN PEMBANGUNAN</h2>
    <table class="kv">
        <tr><td class="n">2.1</td><td class="k">Tajuk Cadangan</td><td class="c">:</td><td>{{ $application->project_title }}</td></tr>
        <tr><td class="n">2.2</td><td class="k">Keterangan</td><td class="c">:</td><td>{!! nl2br(e($application->project_description ?: '-')) !!}</td></tr>
    </table>

    {{-- 3.0 Documents --}}
    <h2>3.0 DOKUMEN YANG DIKEMUKAKAN</h2>
    <table class="grid">
        <tr><th style="width: 6%;">Bil.</th><th style="width: 38%;">Dokumen</th><th>Nama Fail</th><th style="width: 10%;" class="center">Ada</th><th style="width: 15%;">Tarikh</th></tr>
        @foreach ($application->permit_type->requiredDocuments() as $type => $label)
            @php $doc = $application->documentFor($type); @endphp
            <tr>
                <td>{{ $loop->iteration }}.</td>
                <td>{{ $label }}</td>
                <td>{{ $doc?->file_name ?? '-' }}</td>
                <td class="center check">{!! $box((bool) $doc) !!}</td>
                <td>{{ $doc?->uploaded_at?->format('d/m/Y') ?? '-' }}</td>
            </tr>
        @endforeach
    </table>

    {{-- 4.0 File movement (like the checklist on the paper file cover) --}}
    <h2>4.0 REKOD PERJALANAN FAIL</h2>
    <table class="grid">
        <tr><th style="width: 6%;">Bil.</th><th style="width: 42%;">Perkara</th><th style="width: 18%;">Tarikh</th><th>Catatan</th></tr>
        @foreach ($application->fileTrail() as [$step, $date, $detail])
            <tr><td>{{ $loop->iteration }}.</td><td>{{ $step }}</td><td>{{ $date ?? '-' }}</td><td>{{ $detail ?? '-' }}</td></tr>
        @endforeach
    </table>

    {{-- 5.0 Department checking --}}
    <h2>5.0 ULASAN SEMAKAN JABATAN</h2>
    @if ($requests->isEmpty())
        <p>Semua dokumen yang diperlukan telah dikemukakan dengan lengkap dan disahkan oleh jabatan.</p>
    @else
        <p style="margin-bottom: 4px;">Maklumat tambahan telah diminta daripada pemohon seperti berikut dan telah dikemukakan sebelum mesyuarat dijadualkan:</p>
        <table class="grid">
            <tr><th style="width: 16%;">Tarikh</th><th style="width: 24%;">Pegawai</th><th>Maklumat Yang Diminta</th></tr>
            @foreach ($requests as $v)
                <tr><td>{{ $v->created_at->format('d/m/Y') }}</td><td>{{ $v->admin?->name ?? '-' }}</td><td>{{ $v->notes }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- 6.0 Decision: filled in by the system once recorded, otherwise left to be written in --}}
    <h2>6.0 KEPUTUSAN MESYUARAT</h2>
    <table class="grid">
        <tr>
            <td class="check" style="width: 33%;">{!! $box($result === MeetingResult::Lulus) !!} <span style="font-size: 9.5px;">Lulus</span></td>
            <td class="check" style="width: 34%;">{!! $box($result === MeetingResult::LulusDenganPindaan) !!} <span style="font-size: 9.5px;">Lulus Dengan Pindaan</span></td>
            <td class="check">{!! $box($result === MeetingResult::Ditolak) !!} <span style="font-size: 9.5px;">Tolak</span></td>
        </tr>
    </table>
    <div style="margin-top: 6px;">Syarat / Pindaan / Sebab:</div>
    @if ($result && ($meeting->amendments || $meeting->reason))
        <div style="border: 1px solid #111; padding: 5px 7px; margin-top: 3px;">{!! nl2br(e($meeting->amendments ?: $meeting->reason)) !!}</div>
    @elseif ($result)
        <div style="border: 1px solid #111; padding: 5px 7px; margin-top: 3px;">Tiada.</div>
    @else
        <div class="line"></div><div class="line"></div><div class="line"></div>
    @endif

    <table class="sign" style="margin-top: 22px;">
        <tr>
            <td>
                Disediakan oleh:<br><br><br>
                ..................................................<br>
                {{ $admin->name }}<br>
                <span class="muted">{{ $meeting->department }}</span>
            </td>
            <td>
                Pegawai Bertanggungjawab:<br><br><br>
                ..................................................<br>
                {{ $meeting->officer_name }}<br>
                <span class="muted">{{ $meeting->officer_position }}</span><br>
                Tarikh: {{ $result ? ($meeting->decided_at?->format('d/m/Y') ?? '') : '..............................' }}
            </td>
        </tr>
    </table>
</body>
</html>
