<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\Services\AdminService;
use App\Validators\UserValidator;

/** System-administrator dashboard (role-protected by the router). */
final class AdminController extends BaseController
{
    public function __construct(View $view, private AdminService $admin) { parent::__construct($view); }

    public function dashboard(Request $r): Response
    {
        return $this->render('admin/dashboard', $this->admin->dashboard());
    }

    public function users(Request $r): Response
    {
        $role = in_array($r->query('role'), ['CUSTOMER', 'HOTEL_ADMIN', 'SYSTEM_ADMIN'], true) ? $r->query('role') : 'CUSTOMER';
        $page = max(1, (int)$r->query('page', 1));
        $q = trim((string)$r->query('q'));
        [$rows, $total] = $this->admin->listUsers($role, $q, $page);
        return $this->render('admin/users', ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => 10, 'role' => $role, 'q' => $q]);
    }

    public function userForm(Request $r): Response
    {
        $id = $this->id($r);
        return $this->render('admin/user_form', ['u' => $id ? $this->admin->user($id) : null, 'presetRole' => $r->query('role')]);
    }

    public function userStore(Request $r): Response
    {
        $d = (new UserValidator(true))->validate($r->allPost());
        $this->admin->createUser($d);
        return $this->done($r, 'Account created.', '/admin/users?role=' . $d['role']);
    }

    public function userUpdate(Request $r): Response
    {
        $id = $this->id($r);
        $d = (new UserValidator(false))->validate($r->allPost());
        $this->admin->updateUser($this->user()['id'], $id, $d);
        return $this->done($r, 'Account updated.', '/admin/users?role=' . $d['role']);
    }

    public function userToggle(Request $r): Response
    {
        $active = (bool)$r->post('active');
        $id = $this->id($r);
        $role = $this->admin->user($id)['role'];
        $this->admin->setActive($this->user()['id'], $id, $active);
        return $this->done($r, $active ? 'Account activated.' : 'Account deactivated. The user can no longer log in.', "/admin/users?role=$role", $active ? 'success' : 'info');
    }

    public function assignments(Request $r): Response
    {
        return $this->render('admin/assignments', $this->admin->assignmentData());
    }

    public function assign(Request $r): Response
    {
        $this->admin->assign((int)$r->post('user_id'), (int)$r->post('hotel_id'));
        return $this->done($r, 'Hotel administrator assigned.', '/admin/assignments');
    }

    public function unassign(Request $r): Response
    {
        $this->admin->unassign((int)$r->post('user_id'), (int)$r->post('hotel_id'));
        return $this->done($r, 'Assignment removed.', '/admin/assignments', 'info');
    }

    public function bookings(Request $r): Response
    {
        $page = max(1, (int)$r->query('page', 1));
        $filters = ['status' => (string)$r->query('status'), 'q' => trim((string)$r->query('q'))];
        [$rows, $total] = $this->admin->bookings($filters, $page);
        return $this->render('admin/bookings', ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => 12]);
    }

    public function payments(Request $r): Response
    {
        $page = max(1, (int)$r->query('page', 1));
        [$rows, $total] = $this->admin->payments(['status' => (string)$r->query('status'), 'q' => trim((string)$r->query('q'))], $page);
        return $this->render('admin/payments', ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => 12]);
    }
}
