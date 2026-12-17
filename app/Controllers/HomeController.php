<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\Services\HotelService;

final class HomeController extends BaseController
{
    public function __construct(View $view, private HotelService $hotels) { parent::__construct($view); }

    public function index(Request $r): Response
    {
        return $this->render('public/home', $this->hotels->homepage());
    }
}
