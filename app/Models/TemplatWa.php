<?php

namespace App\Models;

use App\Actions\Audit\CatatAudit;
use App\Enums\KejadianWa;
use Illuminate\Database\Eloquent\Model;

/**
 * @property KejadianWa $kejadian
 * @property string $isi
 * @property bool $aktif
 */
class TemplatWa extends Model
{
    protected $table = 'templat_wa';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updated(function (self $templat) {
            $lama = array_intersect_key($templat->getOriginal(), array_flip(['isi', 'aktif']));
            app(CatatAudit::class)->jalankan('wa.templat', $templat, $lama, $templat->only(['isi', 'aktif']));
        });
    }

    protected function casts(): array
    {
        return ['kejadian' => KejadianWa::class, 'aktif' => 'boolean'];
    }
}
