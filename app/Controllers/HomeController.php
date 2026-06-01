<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\AppMeta;

final class HomeController
{
    public function index(): void
    {
        if (!AppMeta::isInstalled()) {
            redirect('install');
        }
        if (!Auth::check()) {
            redirect('login');
        }
        redirect(Auth::isAdmin() ? 'admin' : 'app');
    }
}
