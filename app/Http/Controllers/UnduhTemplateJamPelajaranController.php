<?php

namespace App\Http\Controllers;

use App\Imports\JamPelajaran\TemplateJamPelajaran;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateJamPelajaranController
{
    public function __invoke(TemplateJamPelajaran $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-jam-pelajaran.xlsx')->deleteFileAfterSend(true);
    }
}
