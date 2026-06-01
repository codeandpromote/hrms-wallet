<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

final class DashboardController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $stats = [
            'total_users'   => User::count(),
            'total_admins'  => User::countByRole('admin'),
            'total_wallets' => Wallet::count(),
            'total_money'   => Wallet::totalInCirculation(),
        ];

        $recent = Transaction::recentGlobal(10);

        // Last 14 days credit volume for chart
        $chart = Database::fetchAll(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE type = 'credit' AND created_at >= (CURDATE() - INTERVAL 13 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC"
        );

        view('admin.dashboard', compact('stats', 'recent', 'chart'));
    }
}
