<?php

namespace Tests\Support;

/** XML FIKTIF berformat ekspor aSc Timetables untuk tes. */
class BerkasAsc
{
    /**
     * @param  array<int, array{0: string, 1: string}>  $periode  nomor => [mulai, selesai]
     * @param  array<string, string>  $mapel  id => nama
     * @param  array<string, string>  $guru  id => nama
     * @param  array<string, string>  $kelas  id => nama
     * @param  list<array{0: string, 1: string, 2: list<string>, 3: list<string>}>  $pelajaran  [id, idMapel, idKelas[], idGuru[]]
     * @param  list<array{0: string, 1: int, 2: string}>  $kartu  [idPelajaran, periode, hari "01000"]
     */
    public static function buat(string $path, array $periode, array $mapel, array $guru, array $kelas, array $pelajaran, array $kartu): string
    {
        $e = fn (string $t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES);
        $x = '<?xml version="1.0" encoding="UTF-8"?><timetable ascttversion="2024.24.1" importtype="database"><periods>';
        foreach ($periode as $n => [$m, $s]) {
            $x .= '<period name="'.$n.'" short="'.$n.'" period="'.$n.'" starttime="'.$m.'" endtime="'.$s.'"/>';
        }
        $x .= '</periods><subjects>';
        foreach ($mapel as $id => $n) {
            $x .= '<subject id="'.$id.'" name="'.$e($n).'" short="X"/>';
        }
        $x .= '</subjects><teachers>';
        foreach ($guru as $id => $n) {
            $x .= '<teacher id="'.$id.'" name="'.$e($n).'" short="1"/>';
        }
        $x .= '</teachers><classes>';
        foreach ($kelas as $id => $n) {
            $x .= '<class id="'.$id.'" name="'.$e($n).'" short="'.$e($n).'"/>';
        }
        $x .= '</classes><lessons>';
        foreach ($pelajaran as [$id, $m, $k, $g]) {
            $x .= '<lesson id="'.$id.'" subjectid="'.$m.'" classids="'.implode(',', $k).'" teacherids="'.implode(',', $g).'" groupids="" periodsperweek="1.0"/>';
        }
        $x .= '</lessons><cards>';
        foreach ($kartu as [$id, $p, $hari]) {
            $x .= '<card lessonid="'.$id.'" period="'.$p.'" days="'.$hari.'" weeks="1" terms="1" classroomids=""/>';
        }
        $x .= '</cards></timetable>';

        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, $x);

        return $path;
    }
}
