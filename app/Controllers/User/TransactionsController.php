<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Models\Transaction;
use App\Models\Wallet;

final class TransactionsController
{
    public function forWallet(string $id): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $wallet = Wallet::find((int) $id);
        if (!$wallet || (int) $wallet['user_id'] !== $uid) {
            http_response_code(404); echo 'Not found'; return;
        }
        $page = (int) ($_GET['page'] ?? 1);
        $tx = Transaction::forWallet((int) $id, $page);
        view('user.wallets.show', compact('wallet', 'tx'));
    }
}
