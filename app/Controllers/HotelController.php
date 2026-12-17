<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\Exceptions\ValidationException;
use App\Helpers\DateRange;
use App\Services\{ComparisonService, HotelService};
use App\Validators\SearchValidator;

final class HotelController extends BaseController
{
    public function __construct(View $view, private HotelService $hotels, private ComparisonService $compare) { parent::__construct($view); }

    public function search(Request $r): Response
    {
        $criteria = (new SearchValidator())->validate($r->allQuery());
        return $this->render('public/search', [
            'criteria' => $criteria, 'result' => $this->hotels->search($criteria),
            'options' => $this->hotels->filterOptions(), 'compareIds' => $this->compare->ids(),
        ]);
    }

    public function show(Request $r): Response
    {
        $in = $r->query('check_in');
        $out = $r->query('check_out');
        if ($in || $out) { // reuse the search rules so bad dates give a friendly message
            (new SearchValidator())->validate(['check_in' => $in, 'check_out' => $out]);
        }
        $guests = max(1, (int)$r->query('guests', 1));
        $data = $this->hotels->details($this->id($r), $in ?: null, $out ?: null, $guests);
        return $this->render('public/hotel', $data + ['check_in' => $in, 'check_out' => $out, 'guests' => $guests, 'compareIds' => $this->compare->ids()]);
    }

    /** GET /api/rooms/{id}/quote?check_in=&check_out= → JSON availability + price */
    public function quote(Request $r): Response
    {
        $in = (string)$r->query('check_in');
        $out = (string)$r->query('check_out');
        if (!DateRange::valid($in) || !DateRange::valid($out) || $out <= $in) {
            throw new ValidationException(['check_out' => 'Please select a valid check-out date.'], 'Please select a valid check-out date.');
        }
        return Response::json(true, '', $this->hotels->quote($this->id($r), $in, $out));
    }

    public function compareView(Request $r): Response
    {
        return $this->render('public/compare', ['hotels' => $this->hotels->compare($this->compare->ids())]);
    }

    public function compareAdd(Request $r): Response
    {
        $this->compare->add((int)$r->post('hotel_id'));
        return $r->wantsJson() ? Response::json(true, 'Hotel added to comparison.', ['ids' => $this->compare->ids()]) : $this->done($r, 'Hotel added to comparison.', '/compare');
    }

    public function compareRemove(Request $r): Response
    {
        $this->compare->remove((int)$r->post('hotel_id'));
        return $r->wantsJson() ? Response::json(true, 'Hotel removed from comparison.', ['ids' => $this->compare->ids()]) : $this->done($r, 'Hotel removed from comparison.', '/compare', 'info');
    }

    public function compareClear(Request $r): Response
    {
        $this->compare->clear();
        return $this->done($r, 'Comparison cleared.', '/hotels', 'info');
    }
}
