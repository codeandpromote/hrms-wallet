<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Validator;
use App\Models\User;
use App\Models\Wallet;

final class UsersController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $page   = (int) ($_GET['page'] ?? 1);
        $search = trim((string) ($_GET['q'] ?? ''));
        $role   = trim((string) ($_GET['role'] ?? ''));
        $list = User::paginate($page, 20, $search, $role);
        view('admin.users.index', compact('list', 'search', 'role'));
    }

    public function createForm(): void
    {
        Auth::requireAdmin();
        view('admin.users.create');
    }

    public function create(): void
    {
        Auth::requireAdmin();

        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 'Name', 120)
          ->required('email', 'Email')->email('email', 'Email')->maxLength('email', 'Email', 190)
          ->required('password', 'Password')->minLength('password', 'Password', 8)
          ->in('role', 'Role', ['admin', 'user'])
          ->maxLength('phone', 'Phone', 40)
          ->maxLength('address', 'Address', 500);

        if ($v->passes() && User::emailExists((string) $_POST['email'])) {
            $_SESSION['_errors'] = ['email' => 'A user with this email already exists.'];
            $_SESSION['_old']    = $_POST;
            redirect('admin/users/new');
        }

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/users/new');
        }

        $id = User::create([
            'role'     => $_POST['role'],
            'name'     => $_POST['name'],
            'email'    => $_POST['email'],
            'password' => $_POST['password'],
            'phone'    => $_POST['phone']   ?? null,
            'address'  => $_POST['address'] ?? null,
            'status'   => 'active',
        ]);

        AuditLogger::log('user.create', 'user', $id, [
            'role'  => $_POST['role'],
            'email' => $_POST['email'],
        ]);

        flash_set('success', 'User created.');
        redirect('admin/users/' . $id);
    }

    public function show(string $id): void
    {
        Auth::requireAdmin();
        $user = User::find((int) $id);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }
        $wallets = Wallet::forUser((int) $id);
        view('admin.users.show', compact('user', 'wallets'));
    }

    public function editForm(string $id): void
    {
        Auth::requireAdmin();
        $user = User::find((int) $id);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }
        view('admin.users.edit', compact('user'));
    }

    public function update(string $id): void
    {
        Auth::requireAdmin();
        $user = User::find((int) $id);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }

        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 'Name', 120)
          ->in('role', 'Role', ['admin', 'user'])
          ->in('status', 'Status', ['active', 'disabled'])
          ->maxLength('phone', 'Phone', 40)
          ->maxLength('address', 'Address', 500);

        // Don't let an admin demote themselves to user (last-admin guard)
        if ($user['role'] === 'admin' && $_POST['role'] !== 'admin') {
            $adminCount = (int) Database::fetch("SELECT COUNT(*) c FROM users WHERE role='admin' AND status='active'")['c'];
            if ($adminCount <= 1) {
                $_SESSION['_errors'] = ['role' => 'Cannot demote the last active admin.'];
                $_SESSION['_old']    = $_POST;
                redirect('admin/users/' . $id . '/edit');
            }
        }

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/users/' . $id . '/edit');
        }

        User::adminUpdate((int) $id, [
            'name'    => $_POST['name'],
            'phone'   => $_POST['phone']   ?? null,
            'address' => $_POST['address'] ?? null,
            'role'    => $_POST['role'],
            'status'  => $_POST['status'],
        ]);

        AuditLogger::log('user.update', 'user', (int) $id, [
            'role'   => $_POST['role'],
            'status' => $_POST['status'],
        ]);

        flash_set('success', 'User updated.');
        redirect('admin/users/' . $id);
    }

    public function resetPassword(string $id): void
    {
        Auth::requireAdmin();
        $user = User::find((int) $id);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }

        $v = new Validator($_POST);
        $v->required('password', 'New password')->minLength('password', 'New password', 8);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/users/' . $id);
        }

        User::updatePassword((int) $id, (string) $_POST['password']);
        AuditLogger::log('user.password_reset', 'user', (int) $id);

        flash_set('success', 'Password reset.');
        redirect('admin/users/' . $id);
    }

    public function delete(string $id): void
    {
        Auth::requireAdmin();
        $uid = (int) $id;
        $user = User::find($uid);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }

        if ($uid === Auth::id()) {
            flash_set('error', 'You cannot delete your own account.');
            redirect('admin/users/' . $id);
        }

        if ($user['role'] === 'admin') {
            $adminCount = (int) Database::fetch("SELECT COUNT(*) c FROM users WHERE role='admin' AND status='active'")['c'];
            if ($adminCount <= 1) {
                flash_set('error', 'Cannot delete the last active admin.');
                redirect('admin/users/' . $id);
            }
        }

        \App\Core\Database::execute('DELETE FROM users WHERE id = :id', [':id' => $uid]);
        AuditLogger::log('user.delete', 'user', $uid, ['email' => $user['email']]);

        flash_set('success', 'User deleted.');
        redirect('admin/users');
    }
}
