<?php

namespace App\Http\Controllers;

use App\Imports\Ruang\TemplateRuang;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UnduhTemplateRuangController
{
    public function __invoke(TemplateRuang $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $template->tulis($path);

        return response()->download($path, 'template-ruang.xlsx')->deleteFileAfterSend(true);
    }
}
