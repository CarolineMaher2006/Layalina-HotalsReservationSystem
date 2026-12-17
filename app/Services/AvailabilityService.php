<?php
declare(strict_types=1);
namespace App\Services;

use App\Helpers\DateRange;
use App\Models\Room;
use App\Repositories\Interfaces\{BookingRepositoryInterface, RoomRepositoryInterface};

/**
 * Inventory is counted by QUANTITY and NIGHT, not "one room = one booking".
 * free units for a stay = quantity - max over the stay's nights of (consuming bookings + admin blocks).
 * Bookings overlap a stay when existing_in < requested_out AND existing_out > requested_in
 * (so a guest checking out on the day another checks in never conflicts).
 */
final class AvailabilityService
{
    public function __construct(private BookingRepositoryInterface $bookings, private RoomRepositoryInterface $rooms) {}

    public function unitsForRoom(Room $room, string $in, string $out): int
    {
        return $this->unitsFor([$room->id => $room->quantity], $in, $out)[$room->id];
    }

    /**
     * @param array<int,int> $quantities roomId => total quantity
     * @return array<int,int> roomId => free units for the whole stay
     */
    public function unitsFor(array $quantities, string $in, string $out): array
    {
        $usage = $this->usage(array_keys($quantities), $in, $out);
        $free = [];
        foreach ($quantities as $roomId => $qty) {
            $free[$roomId] = max(0, $qty - (max($usage[$roomId] ?? [0]) ));
        }
        return $free;
    }

    /** Highest number of units in use on any night within [from, to) — used before reducing quantity / blocking. */
    public function peakUsage(int $roomId, string $from, string $to): int
    {
        return max($this->usage([$roomId], $from, $to)[$roomId] ?? [0]);
    }

    /** @return array<int, array<string,int>> roomId => [night => unitsInUse] */
    private function usage(array $roomIds, string $in, string $out): array
    {
        $usage = [];
        foreach ($this->bookings->consumingOverlapping($roomIds, $in, $out) as $b) {
            foreach (DateRange::nights(max($in, $b['check_in']), min($out, $b['check_out'])) as $n) {
                $usage[$b['room_id']][$n] = ($usage[$b['room_id']][$n] ?? 0) + 1;
            }
        }
        foreach ($this->rooms->blocksOverlapping($roomIds, $in, $out) as $blk) {
            foreach (DateRange::nights(max($in, $blk['start_date']), min($out, $blk['end_date'])) as $n) {
                $usage[$blk['room_id']][$n] = ($usage[$blk['room_id']][$n] ?? 0) + (int)$blk['units'];
            }
        }
        return array_map(static fn(array $nights) => $nights ?: [0], $usage) + array_fill_keys($roomIds, [0]);
    }
}
