<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Wallet;

final class ReportsController
{
    public function index(): void
    {
        Auth::requireUser();
        view('user.reports.index');
    }

    public function transactions(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();

        $range    = parse_date_range();
        $type     = (string) ($_GET['type'] ?? '');
        $type     = in_array($type, ['credit', 'debit'], true) ? $type : '';
        $walletId = (int) ($_GET['wallet_id'] ?? 0);

        $where  = 'w.user_id = :u AND t.created_at >= :from AND t.created_at < :toex';
        $params = [':u' => $uid, ':from' => $range['sqlFrom'], ':toex' => $range['sqlToExclusive']];
        if ($type !== '')   { $where .= ' AND t.type = :type'; $params[':type'] = $type; }
        if ($walletId > 0)  { $where .= ' AND w.id = :wid';   $params[':wid']  = $walletId; }

        $summary = Database::fetch(
            "SELECT COUNT(*) AS total_count,
                    COALESCE(SUM(CASE WHEN t.type='credit' THEN t.amount ELSE 0 END), 0) AS total_credits,
                    COALESCE(SUM(CASE WHEN t.type='debit'  THEN t.amount ELSE 0 END), 0) AS total_debits
             FROM transactions t
             JOIN wallets w ON w.id = t.wallet_id
             WHERE {$where}",
            $params
        ) ?: ['total_count' => 0, 'total_credits' => 0, 'total_debits' => 0];

        $sql = "SELECT t.*, w.wallet_number, w.label AS wallet_label, a.name AS admin_name
                FROM transactions t
                JOIN wallets w   ON w.id = t.wallet_id
                LEFT JOIN users a ON a.id = t.performed_by_admin_id
                WHERE {$where}
                ORDER BY t.created_at DESC, t.id DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                "my_transactions_{$range['from']}_to_{$range['to']}.csv",
                ['Date', 'Wallet', 'Label', 'Type', 'Amount (INR)', 'Balance after', 'Reference', 'Note', 'By'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            $r['created_at'],
                            format_wallet_number($r['wallet_number']),
                            $r['wallet_label'] ?? '',
                            $r['type'],
                            number_format((float) $r['amount'], 2, '.', ''),
                            number_format((float) $r['balance_after'], 2, '.', ''),
                            $r['reference'] ?? '',
                            $r['note'] ?? '',
                            $r['admin_name'] ?? '',
                        ];
                    }
                })()
            );
        }

        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;
        $rows = Database::fetchAll($sql . " LIMIT {$perPage} OFFSET {$offset}", $params);
        $lastPage = (int) max(1, ceil(((int) $summary['total_count']) / $perPage));
        $wallets = Wallet::forUser($uid);

        view('user.reports.transactions', compact('range', 'type', 'walletId', 'summary', 'rows', 'page', 'lastPage', 'wallets'));
    }

    public function withdrawals(): void
    {
        Auth::requireUser();
        $uid = (int) Auth::id();

        $range  = parse_date_range();
        $status = (string) ($_GET['status'] ?? '');
        $status = in_array($status, ['pending', 'approved', 'declined'], true) ? $status : '';

        $where  = 'wr.user_id = :u AND wr.requested_at >= :from AND wr.requested_at < :toex';
        $params = [':u' => $uid, ':from' => $range['sqlFrom'], ':toex' => $range['sqlToExclusive']];
        if ($status !== '') { $where .= ' AND wr.status = :status'; $params[':status'] = $status; }

        $summary = Database::fetch(
            "SELECT COUNT(*) AS total_count,
                    COALESCE(SUM(wr.amount), 0) AS total_amount,
                    COUNT(CASE WHEN wr.status='pending'  THEN 1 END) AS pending_count,
                    COUNT(CASE WHEN wr.status='approved' THEN 1 END) AS approved_count,
                    COUNT(CASE WHEN wr.status='declined' THEN 1 END) AS declined_count
             FROM withdrawal_requests wr WHERE {$where}",
            $params
        ) ?: ['total_count' => 0, 'total_amount' => 0, 'pending_count' => 0, 'approved_count' => 0, 'declined_count' => 0];

        $sql = "SELECT wr.*, w.wallet_number, w.label AS wallet_label
                FROM withdrawal_requests wr
                JOIN wallets w ON w.id = wr.wallet_id
                WHERE {$where}
                ORDER BY wr.requested_at DESC, wr.id DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                "my_withdrawals_{$range['from']}_to_{$range['to']}.csv",
                ['Reference', 'Requested', 'Wallet', 'Method', 'Payee', 'Account info', 'Amount (INR)', 'Status', 'Decided at', 'Admin note'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            $r['reference'],
                            $r['requested_at'],
                            format_wallet_number($r['wallet_number']),
                            strtoupper($r['method']),
                            $r['account_holder'],
                            $r['account_info'],
                            number_format((float) $r['amount'], 2, '.', ''),
                            $r['status'],
                            $r['decided_at'] ?? '',
                            $r['admin_note'] ?? '',
                        ];
                    }
                })()
            );
        }

        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;
        $rows = Database::fetchAll($sql . " LIMIT {$perPage} OFFSET {$offset}", $params);
        $lastPage = (int) max(1, ceil(((int) $summary['total_count']) / $perPage));

        view('user.reports.withdrawals', compact('range', 'status', 'summary', 'rows', 'page', 'lastPage'));
    }
}
