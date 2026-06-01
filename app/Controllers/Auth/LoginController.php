<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\AppMeta;
use App\Models\LoginAttempt;
use App\Models\User;

final class LoginController
{
    public function show(): void
    {
        if (!AppMeta::isInstalled()) redirect('install');
        if (Auth::check()) redirect(Auth::isAdmin() ? 'admin' : 'app');
        view('auth.login');
    }

    public function submit(): void
    {
        if (!AppMeta::isInstalled()) redirect('install');

        $v = new Validator($_POST);
        $v->required('email', 'Email')->email('email', 'Email')
          ->required('password', 'Password');

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            unset($_SESSION['_old']['password']);
            redirect('login');
        }

        $email = (string) $_POST['email'];
        $ip    = client_ip();

        if (LoginAttempt::recentFailures($email, $ip) >= 5) {
            $_SESSION['_errors'] = ['email' => 'Too many failed attempts. Try again in 15 minutes.'];
            $_SESSION['_old']    = ['email' => $email];
            redirect('login');
        }

        $user = User::findByEmail($email);
        $ok   = $user && $user['status'] === 'active'
                && password_verify((string) $_POST['password'], $user['password_hash']);

        LoginAttempt::record($email, $ip, $ok);

        if (!$ok) {
            $_SESSION['_errors'] = ['email' => 'Invalid email or password.'];
            $_SESSION['_old']    = ['email' => $email];
            redirect('login');
        }

        Auth::login($user);
        AuditLogger::log('auth.login', 'user', (int) $user['id']);

        redirect($user['role'] === 'admin' ? 'admin' : 'app');
    }

    public function logout(): void
    {
        $uid = Auth::id();
        Auth::logout();
        if ($uid) {
            // session is destroyed, so log directly with NULL actor
            AuditLogger::log('auth.logout', 'user', $uid);
        }
        redirect('login');
    }
}
