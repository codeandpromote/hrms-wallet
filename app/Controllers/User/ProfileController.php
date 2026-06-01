<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Mailer;
use App\Core\Validator;
use App\Models\EmailChangeToken;
use App\Models\User;

final class ProfileController
{
    public function show(): void
    {
        Auth::requireUser();
        $user = Auth::user();
        view('user.profile.show', compact('user'));
    }

    public function update(): void
    {
        Auth::requireUser();

        $v = new Validator($_POST);
        $v->required('name', 'Name')->maxLength('name', 'Name', 120)
          ->maxLength('phone', 'Phone', 40)
          ->maxLength('address', 'Address', 500);

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/profile');
        }

        User::updateProfile((int) Auth::id(), [
            'name'    => $_POST['name'],
            'phone'   => $_POST['phone']   ?? null,
            'address' => $_POST['address'] ?? null,
        ]);

        $_SESSION['uname'] = (string) $_POST['name'];
        AuditLogger::log('profile.update');

        flash_set('success', 'Profile updated.');
        redirect('app/profile');
    }

    public function uploadAvatar(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();

        if (empty($_FILES['avatar']['name'])) {
            flash_set('error', 'Please choose an image file.');
            redirect('app/profile');
        }

        $f = $_FILES['avatar'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            flash_set('error', 'Upload failed.');
            redirect('app/profile');
        }
        if ($f['size'] > 2 * 1024 * 1024) {
            flash_set('error', 'File too large. Max 2MB.');
            redirect('app/profile');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($f['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            flash_set('error', 'Only JPG, PNG, or WEBP allowed.');
            redirect('app/profile');
        }

        $ext = $allowed[$mime];
        $name = 'u' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destDir  = PUBLIC_PATH . '/assets/uploads/avatars';
        $destPath = $destDir . '/' . $name;
        if (!is_dir($destDir)) @mkdir($destDir, 0775, true);

        if (!move_uploaded_file($f['tmp_name'], $destPath)) {
            flash_set('error', 'Could not save the upload.');
            redirect('app/profile');
        }

        // Remove old avatar if present
        $current = Auth::user();
        if (!empty($current['avatar_path'])) {
            $old = PUBLIC_PATH . '/' . ltrim($current['avatar_path'], '/');
            if (is_file($old)) @unlink($old);
        }

        $relative = 'assets/uploads/avatars/' . $name;
        User::updateAvatar($uid, $relative);
        AuditLogger::log('profile.avatar_update');

        flash_set('success', 'Avatar updated.');
        redirect('app/profile');
    }

    public function changePassword(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $user = User::find($uid);

        $v = new Validator($_POST);
        $v->required('current_password', 'Current password')
          ->required('new_password', 'New password')->minLength('new_password', 'New password', 8)
          ->required('new_password_confirm', 'Confirm password')
          ->matches('new_password_confirm', 'new_password', 'Confirm password');

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/profile');
        }

        if (!password_verify((string) $_POST['current_password'], $user['password_hash'])) {
            $_SESSION['_errors'] = ['current_password' => 'Current password is incorrect.'];
            redirect('app/profile');
        }

        User::updatePassword($uid, (string) $_POST['new_password']);
        AuditLogger::log('profile.password_change');

        flash_set('success', 'Password updated.');
        redirect('app/profile');
    }

    public function requestEmailChange(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $user = User::find($uid);

        $v = new Validator($_POST);
        $v->required('new_email', 'New email')->email('new_email', 'New email')->maxLength('new_email', 'New email', 190)
          ->required('current_password', 'Current password');

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/profile');
        }

        if (!password_verify((string) $_POST['current_password'], $user['password_hash'])) {
            $_SESSION['_errors'] = ['current_password' => 'Current password is incorrect.'];
            redirect('app/profile');
        }

        $newEmail = strtolower(trim((string) $_POST['new_email']));
        if ($newEmail === strtolower((string) $user['email'])) {
            $_SESSION['_errors'] = ['new_email' => 'That is already your current email.'];
            redirect('app/profile');
        }
        if (User::emailExists($newEmail, $uid)) {
            $_SESSION['_errors'] = ['new_email' => 'That email is already in use.'];
            redirect('app/profile');
        }

        $raw = EmailChangeToken::issue($uid, $newEmail, 60);
        $link = url('verify-email/' . $raw);

        $sent = Mailer::send(
            $newEmail,
            'Confirm your new email address',
            '<p>Hi ' . e($user['name']) . ',</p>'
            . '<p>Click the link below to confirm changing your login email to <strong>' . e($newEmail) . '</strong>:</p>'
            . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
            . '<p>This link expires in 60 minutes. If you didn\'t request this, ignore this email.</p>'
        );

        AuditLogger::log('profile.email_change_request', 'user', $uid, ['new_email' => $newEmail]);

        if ($sent) {
            flash_set('success', 'We sent a verification link to ' . $newEmail . '.');
        } else {
            // SMTP not configured: surface the link so the user can still verify (dev / first-run convenience).
            flash_set('info', 'Email could not be sent. Open this link to confirm: ' . $link);
        }
        redirect('app/profile');
    }

    public function verifyEmail(string $token): void
    {
        Auth::requireUser();
        $row = EmailChangeToken::consume($token);
        if (!$row) {
            flash_set('error', 'That verification link is invalid or expired.');
            redirect('app/profile');
        }
        if ((int) $row['user_id'] !== (int) Auth::id()) {
            flash_set('error', 'That link belongs to a different account.');
            redirect('app/profile');
        }
        if (User::emailExists((string) $row['new_email'], (int) Auth::id())) {
            flash_set('error', 'That email is already in use by another account.');
            redirect('app/profile');
        }

        User::updateEmail((int) Auth::id(), (string) $row['new_email']);
        AuditLogger::log('profile.email_change_confirm', 'user', (int) Auth::id(), ['new_email' => $row['new_email']]);

        flash_set('success', 'Your email has been updated.');
        redirect('app/profile');
    }
}
