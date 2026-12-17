<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\UnitOfWork;
use App\Exceptions\{BookingException, NotFoundException, ValidationException};
use App\Repositories\Implementations\PdoStatsRepository;
use App\Repositories\Interfaces\{HotelRepositoryInterface, PaymentRepositoryInterface, UserRepositoryInterface};

/** System-administrator use cases: accounts, assignments, monitoring (FR-8.x). */
final class AdminService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private HotelRepositoryInterface $hotels,
        private PaymentRepositoryInterface $payments,
        private PdoStatsRepository $stats,
        private BookingService $bookings,
        private UnitOfWork $uow,
    ) {}

    public function dashboard(): array
    {
        return ['stats' => $this->stats->platform(), 'activity' => $this->stats->recentActivity(8)];
    }

    public function listUsers(?string $role, string $q, int $page): array
    {
        return $this->users->paginate($role, $q, $page, 10);
    }

    public function user(int $id): array
    {
        return $this->users->findRow($id) ?? throw new NotFoundException();
    }

    public function createUser(array $d): int
    {
        if ($this->users->emailExists($d['email'])) {
            throw new ValidationException(['email' => 'This email address is already registered.']);
        }
        return $this->users->create($d + ['password_hash' => password_hash($d['password'], PASSWORD_DEFAULT), 'is_active' => 1]);
    }

    public function updateUser(int $actorId, int $id, array $d): void
    {
        $user = $this->user($id);
        if ($this->users->emailExists($d['email'], $id)) {
            throw new ValidationException(['email' => 'This email address is already registered.']);
        }
        if ($id === $actorId && $d['role'] !== $user['role']) {
            throw new ValidationException(['role' => 'You cannot change your own role.']);
        }
        $this->uow->run(function () use ($id, $d, $user): void {
            $this->users->update($id, ['full_name' => $d['full_name'], 'email' => $d['email'], 'phone' => $d['phone'], 'role' => $d['role']]);
            if (!empty($d['password'])) {
                $this->users->updatePassword($id, password_hash($d['password'], PASSWORD_DEFAULT));
            }
            if ($user['role'] === 'HOTEL_ADMIN' && $d['role'] !== 'HOTEL_ADMIN') {
                foreach ($this->hotels->assignedHotelIds($id) as $hid) { // a non-admin keeps no hotel access
                    $this->hotels->unassign($id, $hid);
                }
            }
        });
    }

    public function setActive(int $actorId, int $id, bool $active): void
    {
        $this->user($id);
        if ($id === $actorId && !$active) {
            throw new BookingException('You cannot deactivate your own account.');
        }
        $this->users->setActive($id, $active);
    }

    public function assign(int $userId, int $hotelId): void
    {
        $u = $this->user($userId);
        if ($u['role'] !== 'HOTEL_ADMIN') {
            throw new ValidationException(['user_id' => 'Please choose a Hotel Administrator account.']);
        }
        if (!$this->hotels->findById($hotelId)) {
            throw new ValidationException(['hotel_id' => 'Please choose a valid hotel.']);
        }
        if (!$this->hotels->assign($userId, $hotelId)) {
            throw new ValidationException(['hotel_id' => 'This administrator is already assigned to that hotel.']);
        }
    }

    public function unassign(int $userId, int $hotelId): void { $this->hotels->unassign($userId, $hotelId); }

    public function assignmentData(): array
    {
        return ['admins' => $this->users->activeHotelAdmins(), 'hotels' => $this->hotels->listForAdmin(null), 'assignments' => $this->hotels->assignments()];
    }

    public function bookings(array $filters, int $page): array { return $this->bookings->listAll($filters, $page); }
    public function payments(array $filters, int $page): array { return $this->payments->paginate($filters, $page, 12); }
}
