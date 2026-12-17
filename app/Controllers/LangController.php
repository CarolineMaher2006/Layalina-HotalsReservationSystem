<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Lang, Request, Response};

final class LangController extends BaseController
{
    public function switch(Request $r): Response
    {
        Lang::set((string)$r->param('code'));
        $ref = $r->referer();
        $host = parse_url((string)$ref, PHP_URL_HOST);
        $same = $ref && $host === explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
        return Response::redirect($same ? $ref : url('/'));
    }
}
