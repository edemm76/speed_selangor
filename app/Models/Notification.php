<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';

    const UPDATED_AT = null;

    protected $fillable = [
        'title',
        'message',
        'target_type', // vendor | admin
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** Bootstrap icon + colour for the list, based on the title */
    public function icon(): array
    {
        return match ($this->title) {
            'Permohonan Baharu' => ['bi-file-earmark-plus', 'primary'],
            'Permohonan Berjaya Dihantar' => ['bi-send-check', 'success'],
            'Permohonan Dihantar Semula' => ['bi-arrow-repeat', 'warning'],
            'Dokumen Sedang Disemak' => ['bi-search', 'info'],
            'Tindakan Diperlukan' => ['bi-exclamation-triangle', 'danger'],
            'Mesyuarat Dijadualkan' => ['bi-calendar-check', 'primary'],
            'Tarikh Mesyuarat Ditukar' => ['bi-calendar-event', 'warning'],
            'Permohonan Diluluskan' => ['bi-award', 'success'],
            'Permohonan Diluluskan dengan Pindaan' => ['bi-award', 'warning'],
            'Permohonan Ditolak' => ['bi-x-circle', 'danger'],
            'Peringatan Mesyuarat Esok' => ['bi-alarm', 'primary'],
            'Keputusan Mesyuarat Belum Direkod' => ['bi-alarm', 'danger'],
            'Melebihi Tempoh Sasaran' => ['bi-exclamation-octagon', 'danger'],
            default => ['bi-bell', 'secondary'],
        };
    }

    /** Who received this notification */
    public function recipients(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'notification_id', 'notification_id');
    }
}