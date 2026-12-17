<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\UnitOfWork;
use App\Exceptions\{BookingException, ForbiddenException, NotFoundException, ValidationException};
use App\Repositories\Implementations\PdoStatsRepository;
use App\Repositories\Interfaces\{BookingRepositoryInterface, HotelRepositoryInterface, RoomRepositoryInterface};

/**
 * Hotel/room management for Hotel Administrators (own hotels only, SR-4.2.4 / FR-4.7)
 * and System Administrators (platform-wide). Authorization lives HERE, on the server — never only in the UI.
 */
final class HotelManagementService
{
    public function __construct(
        private HotelRepositoryInterface $hotels,
        private RoomRepositoryInterface $rooms,
        private BookingRepositoryInterface $bookings,
        private AvailabilityService $availability,
        private ImageService $images,
        private PdoStatsRepository $stats,
        private UnitOfWork $uow,
    ) {}

    // ---------- authorization policy ----------
    /** @param array{id:int,role:string} $user */
    public function authorizeHotel(array $user, int $hotelId): array
    {
        $hotel = $this->hotels->findById($hotelId) ?? throw new NotFoundException();
        if ($user['role'] === 'SYSTEM_ADMIN') {
            return $hotel;
        }
        if ($user['role'] !== 'HOTEL_ADMIN' || !$this->hotels->isAssigned($user['id'], $hotelId)) {
            throw new ForbiddenException();
        }
        return $hotel;
    }

    private function authorizeRoom(array $user, int $roomId): array
    {
        $room = $this->rooms->find($roomId) ?? throw new NotFoundException();
        $this->authorizeHotel($user, (int)$room['hotel_id']);
        return $room;
    }

    /** Hotel ids a user may see bookings/stats for. */
    public function managedHotelIds(array $user): array
    {
        return $user['role'] === 'SYSTEM_ADMIN'
            ? array_map('intval', array_column($this->hotels->listForAdmin(null), 'id'))
            : $this->hotels->assignedHotelIds($user['id']);
    }

    public function managedHotels(array $user): array
    {
        return $this->hotels->listForAdmin($user['role'] === 'SYSTEM_ADMIN' ? null : $user['id']);
    }

    public function dashboard(array $user): array
    {
        $ids = $this->managedHotelIds($user);
        return ['stats' => $this->stats->forHotels($ids), 'revenue' => $this->stats->revenueByHotel($ids)];
    }

    public function formOptions(): array
    {
        return ['cities' => $this->hotels->cities(), 'facilities' => $this->hotels->allFacilities()];
    }

    // ---------- hotels ----------
    public function createHotel(array $user, array $data, array $facilityIds): int
    {
        return (int)$this->uow->run(function () use ($user, $data, $facilityIds): int {
            $id = $this->hotels->create($data);
            $this->hotels->syncFacilities($id, $facilityIds);
            if ($user['role'] === 'HOTEL_ADMIN') {
                $this->hotels->assign($user['id'], $id); // creator manages it (decision D4)
            }
            return $id;
        });
    }

    public function hotelForEdit(array $user, int $id): array
    {
        $hotel = $this->authorizeHotel($user, $id);
        $hotel['facility_ids'] = $this->hotels->hotelFacilityIds($id);
        $hotel['images'] = $this->hotels->images($id);
        return $hotel;
    }

    public function updateHotel(array $user, int $id, array $data, array $facilityIds): void
    {
        $this->authorizeHotel($user, $id);
        $this->uow->run(function () use ($id, $data, $facilityIds): void {
            $this->hotels->update($id, $data);
            $this->hotels->syncFacilities($id, $facilityIds);
        });
    }

    public function setHotelActive(array $user, int $id, bool $active): void
    {
        $this->authorizeHotel($user, $id);
        $this->hotels->setActive($id, $active);
    }

    public function addHotelImage(array $user, int $id, ?array $file): void
    {
        $this->authorizeHotel($user, $id);
        $imageId = $this->images->storeUpload($file);
        $this->hotels->addImage($id, $imageId);
    }

    public function removeHotelImage(array $user, int $id, int $hotelImageId): void
    {
        $this->authorizeHotel($user, $id);
        $imageId = $this->hotels->removeImage($id, $hotelImageId) ?? throw new NotFoundException();
        $this->images->remove($imageId);
    }

    public function makeCover(array $user, int $id, int $hotelImageId): void
    {
        $this->authorizeHotel($user, $id);
        $this->hotels->makeCover($id, $hotelImageId);
    }

    // ---------- rooms ----------
    public function roomsForHotel(array $user, int $hotelId): array
    {
        $hotel = $this->authorizeHotel($user, $hotelId);
        $rooms = $this->rooms->forHotel($hotelId, false);
        $imgs = $this->rooms->imagesFor(array_column($rooms, 'id'));
        foreach ($rooms as &$r) {
            $r['images'] = $imgs[$r['id']] ?? [];
        }
        return ['hotel' => $hotel, 'rooms' => $rooms];
    }

    public function createRoom(array $user, int $hotelId, array $data): int
    {
        $this->authorizeHotel($user, $hotelId);
        return $this->rooms->create($data + ['hotel_id' => $hotelId]);
    }

    public function roomForEdit(array $user, int $roomId): array
    {
        $room = $this->authorizeRoom($user, $roomId);
        $room['images'] = $this->rooms->imagesFor([$roomId])[$roomId] ?? [];
        return $room;
    }

    public function updateRoom(array $user, int $roomId, array $data): void
    {
        $room = $this->authorizeRoom($user, $roomId);
        if ((int)$data['quantity'] < (int)$room['quantity']) {
            // never reduce stock below what is already committed in the next 2 years
            $peak = $this->availability->peakUsage($roomId, date('Y-m-d'), date('Y-m-d', strtotime('+2 years')));
            if ($peak > (int)$data['quantity']) {
                throw new ValidationException(['quantity' => "Cannot go below $peak: that many rooms are already reserved or blocked on some night."]);
            }
        }
        $this->rooms->update($roomId, $data);
    }

    public function setRoomActive(array $user, int $roomId, bool $active): void
    {
        $this->authorizeRoom($user, $roomId);
        $this->rooms->setActive($roomId, $active);
    }

    public function deleteRoom(array $user, int $roomId): string
    {
        $this->authorizeRoom($user, $roomId);
        if ($this->bookings->hasActiveForRoom($roomId)) {
            throw new BookingException('This room type has active reservations and cannot be deleted. Deactivate it instead.');
        }
        try {
            $this->rooms->delete($roomId);
            return 'deleted';
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') { // historical bookings reference it: keep the record, hide the room
                $this->rooms->setActive($roomId, false);
                return 'deactivated';
            }
            throw $e;
        }
    }

    public function addRoomImage(array $user, int $roomId, ?array $file): void
    {
        $this->authorizeRoom($user, $roomId);
        $this->rooms->addImage($roomId, $this->images->storeUpload($file));
    }

    public function removeRoomImage(array $user, int $roomId, int $roomImageId): void
    {
        $this->authorizeRoom($user, $roomId);
        $imageId = $this->rooms->removeImage($roomId, $roomImageId) ?? throw new NotFoundException();
        $this->images->remove($imageId);
    }

    // ---------- availability blocks (FR-4.6 / U12) ----------
    public function availabilityOverview(array $user, int $roomId): array
    {
        $room = $this->authorizeRoom($user, $roomId);
        $today = date('Y-m-d');
        $next30 = date('Y-m-d', strtotime('+30 days'));
        return [
            'room' => $room, 'blocks' => $this->rooms->blocks($roomId),
            'free_next_30' => $room['quantity'] - $this->availability->peakUsage($roomId, $today, $next30),
        ];
    }

    public function addBlock(array $user, int $roomId, array $d): void
    {
        $room = $this->authorizeRoom($user, $roomId);
        if ($d['end_date'] < date('Y-m-d')) {
            throw new ValidationException(['end_date' => 'The period must not be entirely in the past.']);
        }
        if ((int)$d['units'] > (int)$room['quantity']) {
            throw new ValidationException(['units' => "You only have {$room['quantity']} rooms of this type."]);
        }
        $this->uow->run(function () use ($roomId, $room, $d): void {
            $this->rooms->lockForUpdate($roomId); // serialise with concurrent bookings
            $peak = $this->availability->peakUsage($roomId, $d['start_date'], $d['end_date']);
            if ($peak + (int)$d['units'] > (int)$room['quantity']) {
                throw new BookingException('Those rooms are already reserved by customers for overlapping dates, so they cannot be marked unavailable.');
            }
            $this->rooms->addBlock($roomId, $d['start_date'], $d['end_date'], (int)$d['units'], (string)($d['reason'] ?? ''));
        });
    }

    public function deleteBlock(array $user, int $roomId, int $blockId): void
    {
        $this->authorizeRoom($user, $roomId);
        $block = $this->rooms->findBlock($blockId);
        if (!$block || (int)$block['room_id'] !== $roomId) {
            throw new NotFoundException();
        }
        $this->rooms->deleteBlock($blockId);
    }
}
