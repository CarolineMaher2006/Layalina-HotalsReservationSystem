<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Session;
use App\Exceptions\{NotFoundException, ValidationException};
use App\Models\{Role, User};
use App\Repositories\Interfaces\UserRepositoryInterface;

final class AuthService
{
    private const DUMMY_HASH = '$2y$10$usesomesillystringforsaleeOPbpYTSl9.xmFhBEBwdOpzcgJkEDG'; // equalises timing for unknown emails

    public function __construct(private UserRepositoryInterface $users) {}

    public function register(array $d): User
    {
        if ($this->users->emailExists($d['email'])) {
            throw new ValidationException(['email' => 'This email address is already registered.']);
        }
        try {
            $id = $this->users->create([
                'full_name' => $d['full_name'], 'email' => $d['email'], 'phone' => $d['phone'],
                'password_hash' => password_hash($d['password'], PASSWORD_DEFAULT), 'role' => Role::Customer->value,
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') { // lost a race on the unique email index
                throw new ValidationException(['email' => 'This email address is already registered.']);
            }
            throw $e;
        }
        return $this->users->findById($id);
    }

    public function attempt(string $email, string $password): User
    {
        $user = $this->users->findByEmail($email);
        $ok = password_verify($password, $user?->passwordHash ?? self::DUMMY_HASH);
        if (!$user || !$ok) {
            throw new ValidationException(['email' => 'Invalid email or password.'], 'Invalid email or password.');
        }
        if (!$user->isActive) {
            throw new ValidationException(['email' => 'Your account has been deactivated. Please contact support.'], 'Your account has been deactivated. Please contact support.');
        }
        $this->users->touchLogin($user->id);
        return $user;
    }

    /** Starts the authenticated session; the ID is regenerated to prevent session fixation. */
    public function login(User $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        $_SESSION['name'] = $user->fullName;
        $_SESSION['role'] = $user->role->value;
        $_SESSION['last_activity'] = time();
        unset($_SESSION['_expired']);
    }

    public function logout(): void
    {
        Session::destroyKeepingLocale();
    }

    public function profile(int $userId): array
    {
        return $this->users->findRow($userId) ?? throw new NotFoundException();
    }

    public function updateProfile(int $userId, array $d): void
    {
        if ($this->users->emailExists($d['email'], $userId)) {
            throw new ValidationException(['email' => 'This email address is already registered.']);
        }
        if (!empty($d['password'])) {
            $user = $this->users->findById($userId);
            if (!$user || !password_verify((string)$d['current_password'], $user->passwordHash)) {
                throw new ValidationException(['current_password' => 'Your current password is incorrect.']);
            }
            $this->users->updatePassword($userId, password_hash($d['password'], PASSWORD_DEFAULT));
        }
        $this->users->update($userId, ['full_name' => $d['full_name'], 'email' => $d['email'], 'phone' => $d['phone']]);
        $_SESSION['name'] = $d['full_name'];
    }
}
