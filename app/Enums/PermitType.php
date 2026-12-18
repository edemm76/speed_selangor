<?php

namespace App\Enums;

/**
 * Permit type. The system handles Kebenaran Merancang (KM) applications for the
 * Jabatan Perancang Bandar only (scope confirmed by the supervisor).
 * More types can be added here later (label + required documents).
 */
enum PermitType: string
{
    case KebenaranMerancang = 'kebenaran_merancang';

    /** Malay label shown in the UI */
    public function label(): string
    {
        return match ($this) {
            self::KebenaranMerancang => 'Kebenaran Merancang (KM)',
        };
    }

    /**
     * Documents the vendor must upload before submitting (based on the department's
     * Kertas Permohonan KM: land title, official land search, layout plan, planning report
     * and, for companies, the SSM company information).
     * Key = document_type saved in application_documents, value = Malay label.
     * $isCompany: false = leave out the company-only documents, null = list everything.
     */
    public function requiredDocuments(?bool $isCompany = null): array
    {
        $docs = match ($this) {
            self::KebenaranMerancang => [
                'borang_permohonan' => 'Borang Permohonan Kebenaran Merancang',
                'geran_tanah' => 'Salinan Geran / Hakmilik Tanah',
                'carian_rasmi' => 'Sijil Carian Rasmi Tanah',
                'pelan_lokasi' => 'Pelan Lokasi dan Pelan Susun Atur',
                'laporan_cadangan' => 'Laporan Cadangan Pemajuan',
                'dokumen_syarikat' => 'Maklumat Syarikat SSM (Seksyen 58 & 78)',
            ],
        };

        return $isCompany === false ? array_diff_key($docs, array_flip(self::companyOnlyDocuments())) : $docs;
    }

    /** Documents only companies must upload (directors and shareholders from SSM) */
    public static function companyOnlyDocuments(): array
    {
        return ['dokumen_syarikat'];
    }

    /** ['kebenaran_merancang' => 'Kebenaran Merancang (KM)', ...] for dropdowns */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $p) => [$p->value => $p->label()])
            ->all();
    }
}