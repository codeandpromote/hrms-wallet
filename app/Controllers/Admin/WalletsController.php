<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

final class WalletsController
{
    public function show(string $id): void
    {
        Auth::requireAdmin();
        $wallet = Wallet::find((int) $id);
        if (!$wallet) { http_response_code(404); echo 'Not found'; return; }
        $owner = User::find((int) $wallet['user_id']);
        $page = (int) ($_GET['page'] ?? 1);
        $tx = Transaction::forWallet((int) $id, $page);
        view('admin.wallets.show', compact('wallet', 'owner', 'tx'));
    }

    public function createForUser(string $userId): void
    {
        Auth::requireAdmin();
        $user = User::find((int) $userId);
        if (!$user) { http_response_code(404); echo 'Not found'; return; }

        $v = new Validator($_POST);
        $v->maxLength('label', 'Label', 50);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/users/' . $userId);
        }

        $label  = trim((string) ($_POST['label'] ?? '')) ?: null;
        $wallet = Wallet::create((int) $userId, $label);

        AuditLogger::log('wallet.create_by_admin', 'wallet', (int) $wallet['id'], [
            'user_id' => (int) $userId,
            'number'  => $wallet['wallet_number'],
            'label'   => $label,
        ]);

        flash_set('success', 'Wallet ' . format_wallet_number($wallet['wallet_number']) . ' created for ' . $user['name'] . '.');
        redirect('admin/users/' . $userId);
    }

    public function credit(string $id): void
    {
        Auth::requireAdmin();
        $wallet = Wallet::find((int) $id);
        if (!$wallet) { http_response_code(404); echo 'Not found'; return; }

        $v = new Validator($_POST);
        $v->moneyAmount('amount', 'Amount')
          ->maxLength('note', 'Note', 255);

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/wallets/' . $id);
        }

        $amount = (string) $_POST['amount'];
        $note   = trim((string) ($_POST['note'] ?? '')) ?: null;
        $ref    = 'ADM-' . strtoupper(bin2hex(random_bytes(4)));

        $result = Transaction::credit((int) $id, $amount, (int) Auth::id(), $note, $ref);

        AuditLogger::log('wallet.credit', 'wallet', (int) $id, [
            'amount'        => $amount,
            'reference'     => $ref,
            'balance_after' => $result['balance_after'],
        ]);

        flash_set('success', 'Credited ' . money((float) $amount) . ' to wallet.');
        redirect('admin/wallets/' . $id);
    }

    public function debit(string $id): void
    {
        Auth::requireAdmin();
        $wallet = Wallet::find((int) $id);
        if (!$wallet) { http_response_code(404); echo 'Not found'; return; }

        $v = new Validator($_POST);
        $v->moneyAmount('amount', 'Amount')
          ->maxLength('note', 'Note', 255);

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/wallets/' . $id);
        }

        $amount = (string) $_POST['amount'];
        $note   = trim((string) ($_POST['note'] ?? '')) ?: null;
        $ref    = 'ADM-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            $result = Transaction::debit((int) $id, $amount, (int) Auth::id(), $note, $ref);
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('admin/wallets/' . $id);
        }

        AuditLogger::log('wallet.debit', 'wallet', (int) $id, [
            'amount'        => $amount,
            'reference'     => $ref,
            'balance_after' => $result['balance_after'],
        ]);

        flash_set('success', 'Debited ' . money((float) $amount) . ' from wallet.');
        redirect('admin/wallets/' . $id);
    }
}
