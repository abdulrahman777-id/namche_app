<?php

namespace App\Http\Controllers;

use App\Imports\Kalender\TemplateKalender;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateKalenderController
{
    public function __invoke(TemplateKalender $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-kalender-pendidikan.xlsx')->deleteFileAfterSend(true);
    }
}
