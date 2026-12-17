<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\Exceptions\NotFoundException;
use App\Services\ImageService;

/** Streams images stored as BLOBs in the database, with long-lived caching. */
final class MediaController extends BaseController
{
    public function __construct(View $view, private ImageService $images) { parent::__construct($view); }

    public function show(Request $r): Response
    {
        $img = $this->images->find($this->id($r)) ?? throw new NotFoundException();
        $etag = '"' . md5($img['data']) . '"';
        $headers = ['Cache-Control' => 'public, max-age=2592000, immutable', 'ETag' => $etag, 'X-Content-Type-Options' => 'nosniff'];
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            return new Response('', 304, $headers);
        }
        return Response::raw($img['data'], $img['mime_type'], $headers);
    }
}
