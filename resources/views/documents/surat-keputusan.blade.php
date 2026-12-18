{{--
    Surat Keputusan Kebenaran Merancang (decision letter to the applicant), rendered by DomPDF.
    Filled in from the application and the meeting decision. Layout follows the council's letters:
    reference + date, address, subject in capitals, numbered paragraphs, appeal paragraph, signature.
--}}
@php
    use App\Enums\MeetingResult;
    $vendor = $application->vendor;
    $meeting = $application->meeting;
    $result = $meeting->result;
    $letterDate = ($meeting->decided_at ?? $application->decidedAt() ?? $generatedAt)->locale('ms');
    $lines = fn (?string $text) => collect(preg_split('/\r\n|\r|\n/', (string) $text))->map(fn ($l) => trim($l))->filter()->values();
    $site = trim(preg_replace('/\s+/', ' ', $application->site_address));
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <title>Surat Keputusan {{ $application->reference_no }}</title>
    <style>
        @page { margin: 40px 55px 60px 55px; }
        body { font-family: "DejaVu Serif", serif; font-size: 10.5px; color: #111; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .council { font-size: 13px; font-weight: bold; letter-spacing: .3px; }
        .muted { color: #555; }
        .rule { border-top: 2px solid #111; margin: 6px 0 10px; }
        .ref td { padding: 1px 0; }
        .subject { font-weight: bold; text-transform: uppercase; text-align: justify; margin: 12px 0 4px; }
        .subject-line { border-bottom: 1px solid #111; padding-bottom: 6px; margin-bottom: 10px; }
        p { text-align: justify; margin: 0 0 9px; }
        .num td { vertical-align: top; padding: 0 0 9px; text-align: justify; }
        .num td.n { width: 28px; }
        ol { margin: 0 0 9px 0; padding-left: 22px; }
        ol li { margin-bottom: 3px; text-align: justify; }
        .box { border: 1px solid #111; padding: 6px 8px; margin: 2px 0 9px; }
        .sign { margin-top: 18px; }
        .foot { position: fixed; bottom: -40px; left: 0; right: 0; font-size: 7.5px; color: #555; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="foot">
        Surat ini dijana oleh {{ config('speed.full_name') }} pada {{ $generatedAt->format('d/m/Y, h:i A') }} dan tidak memerlukan tandatangan.
    </div>

    <table class="head">
        <tr>
            @if ($logo)
                <td style="width: 62px;"><img src="{{ $logo }}" style="height: 52px;"></td>
            @endif
            <td>
                <div class="council">{{ strtoupper(config('speed.council')) }}</div>
                <div class="muted">{{ $meeting->department }}</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table class="ref">
        <tr><td style="width: 58%;"></td><td style="width: 14%;">Ruj. Kami</td><td>: {{ $application->reference_no }}</td></tr>
        <tr><td></td><td>Tarikh</td><td>: {{ $letterDate->translatedFormat('j F Y') }}</td></tr>
    </table>

    <div style="margin-top: 8px;">
        <strong>{{ strtoupper($vendor->displayName()) }}</strong><br>
        @if ($vendor->isCompany() && $vendor->pic_name)
            u.p. {{ $vendor->pic_name }}<br>
        @endif
        {!! nl2br(e($vendor->address ?: '-')) !!}
    </div>

    <p style="margin-top: 12px;">Tuan/Puan,</p>

    <div class="subject">No. Fail: {{ $application->reference_no }}</div>
    <div class="subject subject-line" style="margin-top: 2px;">
        Permohonan {{ $application->permit_type->label() }} bagi {{ $application->project_title }}@if ($application->lot_no) di atas {{ $application->lotLine() }},@endif di {{ $site }}<br>
        Untuk: {{ $vendor->displayName() }}
    </div>

    <p>Dengan hormatnya saya merujuk kepada perkara di atas.</p>

    <table class="num">
        <tr>
            <td class="n">2.</td>
            <td>
                Untuk makluman tuan/puan, <strong>{{ $meeting->meeting_title }}</strong> yang bersidang pada
                {{ $meeting->meeting_at->locale('ms')->translatedFormat('j F Y') }} telah
                @if ($result === MeetingResult::Lulus)
                    <strong>meluluskan</strong> permohonan {{ $application->permit_type->label() }} tuan/puan.
                @elseif ($result === MeetingResult::LulusDenganPindaan)
                    <strong>meluluskan dengan pindaan</strong> permohonan {{ $application->permit_type->label() }} tuan/puan.
                @else
                    <strong>menolak</strong> permohonan {{ $application->permit_type->label() }} tuan/puan.
                @endif
            </td>
        </tr>

        @if ($result === MeetingResult::LulusDenganPindaan)
            <tr>
                <td class="n">3.</td>
                <td>
                    Kelulusan ini adalah tertakluk kepada pindaan berikut:
                    <ol type="i" style="margin-top: 4px;">
                        @foreach ($lines($meeting->amendments) as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ol>
                    Sehubungan dengan itu, tuan/puan dikehendaki mengemukakan pelan yang telah dipinda kepada {{ $meeting->department }} untuk semakan dan rekod.
                </td>
            </tr>
        @elseif ($result === MeetingResult::Ditolak)
            <tr>
                <td class="n">3.</td>
                <td>
                    Permohonan ini ditolak atas sebab berikut:
                    <ol type="i" style="margin-top: 4px;">
                        @foreach ($lines($meeting->reason) as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ol>
                </td>
            </tr>
        @else
            <tr>
                <td class="n">3.</td>
                <td>
                    Sehubungan dengan itu, tuan/puan dikehendaki mematuhi semua syarat kelulusan yang ditetapkan oleh Majlis.
                    Maklumat lanjut permohonan ini boleh disemak melalui {{ config('speed.full_name') }}.
                </td>
            </tr>
        @endif

        <tr>
            <td class="n">4.</td>
            <td>
                Sekiranya pemohon tidak berpuas hati dengan keputusan atau syarat-syarat keputusan ini, rayuan boleh dibuat kepada
                Lembaga Rayuan Negeri Selangor mengikut peruntukan Subseksyen 23(1), Akta Perancangan Bandar dan Desa 1976 (Akta 172)
                dalam tempoh 30 hari daripada tarikh keputusan disampaikan.
            </td>
        </tr>
    </table>

    <p>Sekian, terima kasih.</p>

    <div class="sign">
        Saya yang menjalankan amanah,<br><br><br>
        <strong>({{ strtoupper($meeting->officer_name) }})</strong><br>
        {{ $meeting->officer_position }}<br>
        {{ $meeting->officer_department }}<br>
        b.p. Yang Dipertua<br>
        {{ config('speed.council') }}
    </div>
</body>
</html>
