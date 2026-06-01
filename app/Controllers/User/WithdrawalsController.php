<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;

final class WithdrawalsController
{
    public function index(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $page = (int) ($_GET['page'] ?? 1);
        $list = WithdrawalRequest::forUser($uid, $page);
        $wallets = Wallet::forUser($uid);
        view('user.withdrawals.index', compact('list', 'wallets'));
    }

    public function store(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();

        $v = new Validator($_POST);
        $v->required('wallet_id', 'Wallet')
          ->moneyAmount('amount', 'Amount')
          ->required('method', 'Method')->in('method', 'Method', ['upi', 'bank'])
          ->required('account_holder', 'Account holder')->maxLength('account_holder', 'Account holder', 120)
          ->required('account_info', 'Account details')->maxLength('account_info', 'Account details', 255)
          ->maxLength('user_note', 'Note', 500);

        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('app/withdrawals');
        }

        $walletId = (int) $_POST['wallet_id'];
        $wallet   = Wallet::find($walletId);
        if (!$wallet || (int) $wallet['user_id'] !== $uid) {
            $_SESSION['_old']    = $_POST;
            $_SESSION['_errors'] = ['wallet_id' => 'Selected wallet is not yours or no longer exists.'];
            redirect('app/withdrawals');
        }

        try {
            $result = WithdrawalRequest::create([
                'user_id'        => $uid,
                'wallet_id'      => $walletId,
                'amount'         => (string) $_POST['amount'],
                'method'         => (string) $_POST['method'],
                'account_holder' => trim((string) $_POST['account_holder']),
                'account_info'   => trim((string) $_POST['account_info']),
                'user_note'      => trim((string) ($_POST['user_note'] ?? '')) ?: null,
            ]);
        } catch (\PDOException $e) {
            error_log('[withdrawal] PDO: ' . $e->getMessage());
            $_SESSION['_old'] = $_POST;
            flash_set('error', 'Database error while creating the request. Please contact support.');
            redirect('app/withdrawals');
        } catch (\RuntimeException $e) {
            $_SESSION['_old']    = $_POST;
            $_SESSION['_errors'] = ['amount' => $e->getMessage()];
            redirect('app/withdrawals');
        } catch (\Throwable $e) {
            error_log('[withdrawal] ' . $e->getMessage());
            $_SESSION['_old'] = $_POST;
            flash_set('error', 'Could not submit the withdrawal request. Please try again.');
            redirect('app/withdrawals');
        }

        AuditLogger::log('withdrawal.request', 'withdrawal_request', $result['id'], [
            'reference' => $result['reference'],
            'amount'    => $result['amount'],
            'wallet_id' => $walletId,
        ]);

        unset($_SESSION['_old']);
        flash_set('success', 'Withdrawal request ' . $result['reference'] . ' submitted. Funds are held until an admin reviews it.');
        redirect('app/withdrawals');
    }
}
