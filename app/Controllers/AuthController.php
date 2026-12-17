<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Flash, Request, Response, View};
use App\Models\Role;
use App\Services\AuthService;
use App\Validators\{LoginValidator, RegisterValidator};

final class AuthController extends BaseController
{
    public function __construct(View $view, private AuthService $auth) { parent::__construct($view); }

    public function loginForm(Request $r): Response
    {
        if (auth_user()) {
            return $this->redirect(Role::from($_SESSION['role'])->home());
        }
        return $this->render('auth/login', ['next' => $this->safeNext($r->query('next'))]);
    }

    public function login(Request $r): Response
    {
        $d = (new LoginValidator())->validate($r->allPost());
        $user = $this->auth->attempt($d['email'], $d['password']);
        $this->auth->login($user);
        $next = $this->safeNext($r->post('next'));
        Flash::success(t('Welcome back, :name!', ['name' => explode(' ', $user->fullName)[0]]));
        // customers return to where they were; admins always land on their own dashboard
        return $this->redirect($user->role === Role::Customer && $next ? $next : $user->role->home());
    }

    public function registerForm(Request $r): Response
    {
        return auth_user() ? $this->redirect('/account') : $this->render('auth/register');
    }

    public function register(Request $r): Response
    {
        $d = (new RegisterValidator())->validate($r->allPost());
        $user = $this->auth->register($d);
        $this->auth->login($user);
        Flash::success('Your account has been created. Welcome to Layalina!');
        return $this->redirect('/account');
    }

    public function logout(Request $r): Response
    {
        $this->auth->logout();
        Flash::info('You have been logged out.');
        return $this->redirect('/');
    }
}
