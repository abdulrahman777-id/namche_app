<?php

namespace App\Http\Controllers;

use App\Imports\Karyawan\TemplateKaryawan;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateKaryawanController
{
    public function __invoke(TemplateKaryawan $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-karyawan.xlsx')->deleteFileAfterSend(true);
    }
}
