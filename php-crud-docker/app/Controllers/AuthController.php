<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;

final class AuthController
{
    public function showLogin(): void
    {
        if (auth()) {
            redirect('/');
        }
        (new User())->ensureDefaultAdmin();
        view('auth/login', ['title' => __('auth.sign_in')], 'guest');
        clear_input();
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        // Simple brute-force protection: 5 failed attempts -> wait 60 seconds
        $lock = $_SESSION['_login_lock'] ?? 0;
        if ($lock > time()) {
            flash('danger', __('flash.locked', ['n' => $lock - time()]));
            redirect('login');
        }

        $users = new User();
        $users->ensureDefaultAdmin();
        $user = $users->findByUsername($username);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $_SESSION['_login_fails'] = ($_SESSION['_login_fails'] ?? 0) + 1;
            if ($_SESSION['_login_fails'] >= 5) {
                $_SESSION['_login_lock'] = time() + 60;
                $_SESSION['_login_fails'] = 0;
            }
            with_input(['username' => $username], []);
            flash('danger', __('flash.bad_login'));
            redirect('login');
        }

        session_regenerate_id(true);
        unset($_SESSION['_login_fails'], $_SESSION['_login_lock']);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'name' => $user['full_name']];
        $users->touchLogin((int)$user['id']);

        flash('success', __('flash.welcome', ['name' => $user['full_name']]));
        redirect('/');
    }

    public function logout(): void
    {
        $lang = lang();
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['lang'] = $lang;
        flash('success', __('flash.signed_out'));
        redirect('login');
    }
}
