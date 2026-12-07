<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        render('login', [], null);
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $admin = $username !== ''
            ? Database::one('SELECT * FROM admins WHERE LOWER(username) = LOWER(?)', [$username])
            : null;

        if ($admin === null || !password_verify($password, (string) $admin['password_hash'])) {
            flash('Username atau password salah.', 'danger');
            redirect('/login');
        }

        Auth::login((int) $admin['id']);
        flash('Selamat datang, ' . $admin['name'] . '.');
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }
}
