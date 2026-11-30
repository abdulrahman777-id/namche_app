<?php

namespace App\Http\Controllers;

use App\Imports\Dapodik\TemplateGuru;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateGuruController
{
    public function __invoke(TemplateGuru $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-guru.xlsx')->deleteFileAfterSend(true);
    }
}
