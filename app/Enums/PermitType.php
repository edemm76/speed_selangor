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
     * Documents the vendor must upload before submitting.
     * Key = document_type saved in application_documents, value = Malay label.
     */
    public function requiredDocuments(): array
    {
        return match ($this) {
            self::KebenaranMerancang => [
                'borang_permohonan' => 'Borang Permohonan',
                'geran_tanah' => 'Salinan Geran Tanah',
                'pelan_lokasi' => 'Pelan Lokasi / Tapak',
                'laporan_cadangan' => 'Laporan Cadangan Pemajuan',
            ],
        };
    }

    /** ['kebenaran_merancang' => 'Kebenaran Merancang (KM)', ...] for dropdowns */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $p) => [$p->value => $p->label()])
            ->all();
    }
}