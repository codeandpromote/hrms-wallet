<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Models\Transaction;
use App\Models\Wallet;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();
        $wallets = Wallet::forUser($uid);
        $recent  = Transaction::recentForUser($uid, 10);

        $total = '0.0000';
        foreach ($wallets as $w) $total = bcadd($total, (string) $w['balance'], 4);

        view('user.dashboard', compact('wallets', 'recent', 'total'));
    }
}
