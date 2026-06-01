<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\Wallet;

final class WalletsController
{
    public function index(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $wallets = Wallet::forUser($uid);
        view('user.wallets.index', compact('wallets'));
    }

    public function create(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();

        $v = new Validator($_POST);
        $v->maxLength('label', 'Label', 50);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/wallets');
        }

        $label = trim((string) ($_POST['label'] ?? '')) ?: null;
        $wallet = Wallet::create($uid, $label);

        AuditLogger::log('wallet.create', 'wallet', (int) $wallet['id'], [
            'number' => $wallet['wallet_number'],
            'label'  => $label,
        ]);

        flash_set('success', 'New wallet created: ' . format_wallet_number($wallet['wallet_number']));
        redirect('app/wallets');
    }

    public function updateLabel(string $id): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $wallet = Wallet::find((int) $id);
        if (!$wallet || (int) $wallet['user_id'] !== $uid) {
            http_response_code(404); echo 'Not found'; return;
        }

        $v = new Validator($_POST);
        $v->maxLength('label', 'Label', 50);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/wallets');
        }

        $label = trim((string) ($_POST['label'] ?? '')) ?: null;
        Wallet::updateLabel((int) $id, $label);
        AuditLogger::log('wallet.label_update', 'wallet', (int) $id, ['label' => $label]);

        flash_set('success', 'Label updated.');
        redirect('app/wallets');
    }

    public function delete(string $id): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $wallet = Wallet::find((int) $id);
        if (!$wallet || (int) $wallet['user_id'] !== $uid) {
            http_response_code(404); echo 'Not found'; return;
        }
        if (bccomp((string) $wallet['balance'], '0', 4) !== 0) {
            flash_set('error', 'Wallet balance must be zero before deleting.');
            redirect('app/wallets');
        }

        Wallet::delete((int) $id);
        AuditLogger::log('wallet.delete', 'wallet', (int) $id, ['number' => $wallet['wallet_number']]);

        flash_set('success', 'Wallet deleted.');
        redirect('app/wallets');
    }
}
