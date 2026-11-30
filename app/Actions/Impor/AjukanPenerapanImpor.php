<?php

namespace App\Actions\Impor;

use App\Actions\Audit\CatatAudit;
use App\Jobs\TerapkanImporDapodik;
use App\Models\Impor;
use InvalidArgumentException;

class AjukanPenerapanImpor
{
    public function __construct(private CatatAudit $audit) {}

    public function jalankan(Impor $impor): Impor
    {
        if ($impor->status !== 'pratinjau') {
            throw new InvalidArgumentException('Hanya impor berstatus pratinjau yang dapat diterapkan.');
        }

        $impor->update(['status' => 'antre']);
        $this->audit->jalankan('impor.terapkan', $impor, null, [
            'jenis' => $impor->jenis,
            'nama_file' => $impor->nama_file,
            'ringkasan' => $impor->ringkasan,
        ]);

        TerapkanImporDapodik::dispatch($impor->id);

        return $impor->refresh();
    }
}
