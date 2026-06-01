<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\Transaction;

final class TransactionsController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $page   = (int) ($_GET['page'] ?? 1);
        $search = trim((string) ($_GET['q'] ?? ''));
        $list = Transaction::globalPaginate($page, 30, $search);
        view('admin.transactions.index', compact('list', 'search'));
    }
}
