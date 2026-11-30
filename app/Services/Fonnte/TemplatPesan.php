<?php

namespace App\Services\Fonnte;

use App\Enums\KejadianWa;
use App\Models\TemplatWa;

/** Templat pesan per kejadian (FR-17). Tanpa baris di tabel, templat bawaan enum dipakai dan aktif. */
class TemplatPesan
{
    /** @var array<string, TemplatWa>|null */
    private ?array $cache = null;

    public function aktif(KejadianWa $kejadian): bool
    {
        if (! $kejadian->dapatDinonaktifkan()) {
            return true;
        }

        $baris = $this->semua()[$kejadian->value] ?? null;

        return $baris === null || $baris->aktif;
    }

    public function isi(KejadianWa $kejadian): string
    {
        $isi = trim((string) ($this->semua()[$kejadian->value]->isi ?? ''));

        return $isi === '' ? $kejadian->templatBawaan() : $isi;
    }

    /**
     * @param  array<string, scalar|null>  $data
     */
    public function render(KejadianWa $kejadian, array $data, ?string $isi = null): string
    {
        $isi ??= $this->isi($kejadian);

        $pesan = preg_replace_callback('/\{(\w+)\}/', function (array $cocok) use ($data) {
            return $this->bersih((string) ($data[$cocok[1]] ?? ''));
        }, $isi) ?? $isi;

        return trim($pesan);
    }

    public function lupakan(): void
    {
        $this->cache = null;
    }

    /** Data masuk dari pengguna (alasan, nama) dibersihkan dari karakter kontrol dan dibatasi panjangnya (1000 karakter). */
    private function bersih(string $nilai): string
    {
        $nilai = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $nilai) ?? '';

        return mb_substr(trim($nilai), 0, 1000);
    }

    /** @return array<string, TemplatWa> */
    private function semua(): array
    {
        return $this->cache ??= TemplatWa::query()->get()->keyBy(fn (TemplatWa $t) => $t->kejadian->value)->all();
    }
}
