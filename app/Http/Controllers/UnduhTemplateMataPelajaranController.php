<?php

namespace App\Http\Controllers;

use App\Imports\MataPelajaran\TemplateMataPelajaran;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateMataPelajaranController
{
    public function __invoke(TemplateMataPelajaran $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-mata-pelajaran.xlsx')->deleteFileAfterSend(true);
    }
}
