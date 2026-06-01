<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\AppMeta;
use App\Models\User;

final class InstallController
{
    public function show(): void
    {
        if (AppMeta::isInstalled()) {
            flash_set('info', 'The application is already installed.');
            redirect('login');
        }
        view('install.show');
    }

    public function submit(): void
    {
        if (AppMeta::isInstalled()) {
            redirect('login');
        }

        $v = new Validator($_POST);
        $v->required('name', 'Full name')->maxLength('name', 'Full name', 120)
          ->required('email', 'Email')->email('email', 'Email')->maxLength('email', 'Email', 190)
          ->required('password', 'Password')->minLength('password', 'Password', 8)
          ->required('password_confirm', 'Confirm password')
          ->matches('password_confirm', 'password', 'Confirm password');

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('install');
        }

        $userId = User::create([
            'role'     => 'admin',
            'name'     => $_POST['name'],
            'email'    => $_POST['email'],
            'password' => $_POST['password'],
            'status'   => 'active',
        ]);

        AppMeta::set('installed', '1');
        AppMeta::set('installed_at', date('c'));

        // Log them in immediately
        Auth::login(['id' => $userId, 'role' => 'admin', 'name' => $_POST['name']]);
        AuditLogger::log('install.complete', 'user', $userId);

        flash_set('success', 'Installation complete. Welcome.');
        redirect('admin');
    }
}
