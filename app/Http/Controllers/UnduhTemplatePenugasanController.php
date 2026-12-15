<?php

namespace App\Http\Controllers;

use App\Imports\Penugasan\TemplatePenugasan;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplatePenugasanController
{
    public function __invoke(TemplatePenugasan $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-penugasan.xlsx')->deleteFileAfterSend(true);
    }
}
