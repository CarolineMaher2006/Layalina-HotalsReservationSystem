<?php
declare(strict_types=1);
namespace App\Services;

use App\DTOs\SearchCriteria;
use App\Exceptions\NotFoundException;
use App\Helpers\DateRange;
use App\Repositories\Implementations\PdoContentRepository;
use App\Repositories\Interfaces\{HotelRepositoryInterface, RoomRepositoryInterface};

/** Public read-side: search, details, comparison. */
final class HotelService
{
    public function __construct(
        private HotelRepositoryInterface $hotels,
        private RoomRepositoryInterface $rooms,
        private AvailabilityService $availability,
        private BookingExpirationService $expiration,
        private PdoContentRepository $content,
    ) {}

    /** FR-2.1…2.5: only hotels with a room that fits the guests, price range AND is free for every night. */
    public function search(SearchCriteria $c): array
    {
        $this->expiration->sweep();
        $candidates = $this->hotels->candidateRooms($c);

        if ($c->hasDates() && $candidates) {
            $qty = [];
            foreach ($candidates as $r) {
                $qty[(int)$r['room_id']] = (int)$r['quantity'];
            }
            $free = $this->availability->unitsFor($qty, $c->checkIn, $c->checkOut);
            $candidates = array_filter($candidates, static fn($r) => $free[(int)$r['room_id']] > 0);
        }

        $minPrice = [];
        foreach ($candidates as $r) {
            $hid = (int)$r['hotel_id'];
            $minPrice[$hid] = isset($minPrice[$hid]) ? min($minPrice[$hid], (float)$r['price_per_night']) : (float)$r['price_per_night'];
        }
        $hotels = $this->hotels->summaries(array_keys($minPrice));
        $items = [];
        foreach ($minPrice as $hid => $price) {
            $items[] = $hotels[$hid] + ['min_price' => $price];
        }
        usort($items, match ($c->sort) {
            'price_asc' => static fn($a, $b) => $a['min_price'] <=> $b['min_price'],
            'price_desc' => static fn($a, $b) => $b['min_price'] <=> $a['min_price'],
            'rating' => static fn($a, $b) => [$b['star_rating'], $a['min_price']] <=> [$a['star_rating'], $b['min_price']],
            'name' => static fn($a, $b) => strcasecmp($a['name'], $b['name']),
            default => static fn($a, $b) => [$b['is_featured'], $b['star_rating'], $a['min_price']] <=> [$a['is_featured'], $a['star_rating'], $b['min_price']],
        });

        $total = count($items);
        $pages = max(1, (int)ceil($total / $c->perPage));
        $page = min($c->page, $pages);
        $items = array_slice($items, ($page - 1) * $c->perPage, $c->perPage);
        $fac = $this->hotels->facilitiesFor(array_column($items, 'id'));
        foreach ($items as &$i) {
            $i['facilities'] = $fac[$i['id']] ?? [];
        }
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function details(int $hotelId, ?string $in, ?string $out, int $guests): array
    {
        $this->expiration->sweep();
        $hotel = $this->hotels->findById($hotelId);
        if (!$hotel || !$hotel['is_active']) {
            throw new NotFoundException();
        }
        $rooms = $this->rooms->forHotel($hotelId, true);
        $images = $this->rooms->imagesFor(array_column($rooms, 'id'));
        $free = [];
        $nights = null;
        if ($in && $out) {
            $free = $this->availability->unitsFor(array_column($rooms, 'quantity', 'id'), $in, $out);
            $nights = DateRange::count($in, $out);
        }
        foreach ($rooms as &$r) {
            $r['images'] = $images[$r['id']] ?? [];
            $r['units_left'] = $free[$r['id']] ?? null;                  // null = dates not chosen yet
            $r['fits_guests'] = $guests <= (int)$r['capacity'];
            $r['total'] = $nights ? $nights * (float)$r['price_per_night'] : null;
        }
        return [
            'hotel' => $hotel, 'images' => $this->hotels->images($hotelId), 'rooms' => $rooms,
            'facilities' => $this->hotels->facilitiesFor([$hotelId])[$hotelId] ?? [], 'nights' => $nights,
        ];
    }

    /** Live quote used by the room cards (AJAX). */
    public function quote(int $roomId, string $in, string $out): array
    {
        $this->expiration->sweep();
        $room = $this->rooms->findModel($roomId);
        if (!$room || !$room->isActive) {
            throw new NotFoundException();
        }
        $units = $this->availability->unitsForRoom($room, $in, $out);
        $nights = DateRange::count($in, $out);
        return ['units' => $units, 'nights' => $nights, 'total' => $nights * $room->pricePerNight, 'price' => $room->pricePerNight];
    }

    public function compare(array $ids): array
    {
        $hotels = $this->hotels->summaries($ids);
        $fac = $this->hotels->facilitiesFor($ids);
        $rooms = $this->rooms->forHotels($ids);
        $out = [];
        foreach ($ids as $id) {
            if (!isset($hotels[$id]) || !$hotels[$id]['is_active']) {
                continue;
            }
            $hr = array_values(array_filter($rooms, static fn($r) => (int)$r['hotel_id'] === $id));
            $out[] = $hotels[$id] + [
                'facilities' => $fac[$id] ?? [], 'rooms' => $hr,
                'min_price' => $hr ? min(array_column($hr, 'price_per_night')) : null,
                'max_capacity' => $hr ? max(array_column($hr, 'capacity')) : null,
            ];
        }
        return $out;
    }

    public function homepage(): array
    {
        $ids = $this->hotels->featured(6);
        $hotels = $this->hotels->summaries($ids);
        $rooms = $this->rooms->forHotels($ids);
        $fac = $this->hotels->facilitiesFor($ids);
        $featured = [];
        foreach ($ids as $id) {
            $hr = array_filter($rooms, static fn($r) => (int)$r['hotel_id'] === $id);
            $featured[] = $hotels[$id] + ['min_price' => $hr ? min(array_column($hr, 'price_per_night')) : 0, 'facilities' => $fac[$id] ?? []];
        }
        return ['featured' => $featured, 'cities' => $this->hotels->cities(), 'facilities' => $this->hotels->allFacilities(), 'testimonials' => $this->content->testimonials()];
    }

    public function filterOptions(): array
    {
        return ['cities' => $this->hotels->cities(), 'facilities' => $this->hotels->allFacilities()];
    }
}
