<?php

namespace App\Exceptions;

use DomainException;

/** Jadwal ditolak karena bentrok (guru mengajar dua kelas, kelas punya dua pelajaran, atau jam tidak valid). */
class BentrokJadwal extends DomainException {}
