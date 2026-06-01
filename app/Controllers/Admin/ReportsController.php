<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;

final class ReportsController
{
    public function index(): void
    {
        Auth::requireAdmin();
        view('admin.reports.index');
    }

    public function transactions(): void
    {
        Auth::requireAdmin();
        $range = parse_date_range();
        $type  = (string) ($_GET['type'] ?? '');
        $type  = in_array($type, ['credit', 'debit'], true) ? $type : '';

        $where = 't.created_at >= :from AND t.created_at < :toex';
        $params = [':from' => $range['sqlFrom'], ':toex' => $range['sqlToExclusive']];
        if ($type !== '') {
            $where .= ' AND t.type = :type';
            $params[':type'] = $type;
        }

        $summary = Database::fetch(
            "SELECT
                COUNT(*) AS total_count,
                COALESCE(SUM(CASE WHEN t.type='credit' THEN t.amount ELSE 0 END), 0) AS total_credits,
                COALESCE(SUM(CASE WHEN t.type='debit'  THEN t.amount ELSE 0 END), 0) AS total_debits,
                COUNT(CASE WHEN t.type='credit' THEN 1 END) AS credit_count,
                COUNT(CASE WHEN t.type='debit'  THEN 1 END) AS debit_count
             FROM transactions t WHERE {$where}",
            $params
        ) ?: ['total_count' => 0, 'total_credits' => 0, 'total_debits' => 0, 'credit_count' => 0, 'debit_count' => 0];

        // Daily series for chart
        $series = Database::fetchAll(
            "SELECT DATE(t.created_at) AS d,
                    COALESCE(SUM(CASE WHEN t.type='credit' THEN t.amount ELSE 0 END), 0) AS credits,
                    COALESCE(SUM(CASE WHEN t.type='debit'  THEN t.amount ELSE 0 END), 0) AS debits
             FROM transactions t WHERE {$where}
             GROUP BY DATE(t.created_at) ORDER BY d ASC",
            $params
        );

        $sql = "SELECT t.*, w.wallet_number, w.label AS wallet_label,
                       u.name AS user_name, u.email AS user_email,
                       a.name AS admin_name
                FROM transactions t
                JOIN wallets w ON w.id = t.wallet_id
                JOIN users u   ON u.id = w.user_id
                LEFT JOIN users a ON a.id = t.performed_by_admin_id
                WHERE {$where}
                ORDER BY t.created_at DESC, t.id DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                "transactions_{$range['from']}_to_{$range['to']}.csv",
                ['Date', 'User', 'Email', 'Wallet', 'Label', 'Type', 'Amount (INR)', 'Balance After', 'Admin', 'Reference', 'Note'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            $r['created_at'],
                            $r['user_name'],
                            $r['user_email'],
                            format_wallet_number($r['wallet_number']),
                            $r['wallet_label'] ?? '',
                            $r['type'],
                            number_format((float) $r['amount'], 2, '.', ''),
                            number_format((float) $r['balance_after'], 2, '.', ''),
                            $r['admin_name'] ?? '',
                            $r['reference'] ?? '',
                            $r['note'] ?? '',
                        ];
                    }
                })()
            );
        }

        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;
        $rowsSql = $sql . " LIMIT {$perPage} OFFSET {$offset}";
        $rows = Database::fetchAll($rowsSql, $params);
        $lastPage = (int) max(1, ceil(((int) $summary['total_count']) / $perPage));

        view('admin.reports.transactions', compact('range', 'type', 'summary', 'series', 'rows', 'page', 'lastPage'));
    }

    public function withdrawals(): void
    {
        Auth::requireAdmin();
        $range  = parse_date_range();
        $status = (string) ($_GET['status'] ?? '');
        $method = (string) ($_GET['method'] ?? '');
        $status = in_array($status, ['pending', 'approved', 'declined'], true) ? $status : '';
        $method = in_array($method, ['upi', 'bank'], true) ? $method : '';

        $where = 'wr.requested_at >= :from AND wr.requested_at < :toex';
        $params = [':from' => $range['sqlFrom'], ':toex' => $range['sqlToExclusive']];
        if ($status !== '') { $where .= ' AND wr.status = :status'; $params[':status'] = $status; }
        if ($method !== '') { $where .= ' AND wr.method = :method'; $params[':method'] = $method; }

        $summary = Database::fetch(
            "SELECT
                COUNT(*) AS total_count,
                COALESCE(SUM(wr.amount), 0) AS total_amount,
                COUNT(CASE WHEN wr.status='pending'  THEN 1 END) AS pending_count,
                COUNT(CASE WHEN wr.status='approved' THEN 1 END) AS approved_count,
                COUNT(CASE WHEN wr.status='declined' THEN 1 END) AS declined_count,
                COALESCE(SUM(CASE WHEN wr.status='approved' THEN wr.amount ELSE 0 END), 0) AS approved_amount
             FROM withdrawal_requests wr WHERE {$where}",
            $params
        ) ?: ['total_count' => 0, 'total_amount' => 0, 'pending_count' => 0, 'approved_count' => 0, 'declined_count' => 0, 'approved_amount' => 0];

        $sql = "SELECT wr.*,
                       u.name AS user_name, u.email AS user_email,
                       w.wallet_number, w.label AS wallet_label,
                       a.name AS admin_name
                FROM withdrawal_requests wr
                JOIN users u   ON u.id = wr.user_id
                JOIN wallets w ON w.id = wr.wallet_id
                LEFT JOIN users a ON a.id = wr.decided_by_admin_id
                WHERE {$where}
                ORDER BY wr.requested_at DESC, wr.id DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                "withdrawals_{$range['from']}_to_{$range['to']}.csv",
                ['Reference', 'Requested', 'User', 'Email', 'Wallet', 'Method', 'Payee', 'Account info', 'Amount (INR)', 'Status', 'Decided at', 'Decided by', 'Admin note'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            $r['reference'],
                            $r['requested_at'],
                            $r['user_name'],
                            $r['user_email'],
                            format_wallet_number($r['wallet_number']),
                            strtoupper($r['method']),
                            $r['account_holder'],
                            $r['account_info'],
                            number_format((float) $r['amount'], 2, '.', ''),
                            $r['status'],
                            $r['decided_at'] ?? '',
                            $r['admin_name'] ?? '',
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

        view('admin.reports.withdrawals', compact('range', 'status', 'method', 'summary', 'rows', 'page', 'lastPage'));
    }

    public function wallets(): void
    {
        Auth::requireAdmin();
        $search = trim((string) ($_GET['q'] ?? ''));

        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (u.name LIKE :s OR u.email LIKE :s OR w.wallet_number LIKE :s OR w.label LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }

        $summary = Database::fetch(
            "SELECT COUNT(*) AS total_wallets,
                    COUNT(DISTINCT w.user_id) AS users_with_wallets,
                    COALESCE(SUM(w.balance), 0) AS total_balance,
                    COALESCE(MAX(w.balance), 0) AS max_balance,
                    COALESCE(AVG(w.balance), 0) AS avg_balance
             FROM wallets w JOIN users u ON u.id = w.user_id WHERE {$where}",
            $params
        ) ?: ['total_wallets' => 0, 'users_with_wallets' => 0, 'total_balance' => 0, 'max_balance' => 0, 'avg_balance' => 0];

        $sql = "SELECT w.id, w.wallet_number, w.label, w.balance, w.currency, w.status, w.created_at,
                       u.id AS user_id, u.name AS user_name, u.email AS user_email
                FROM wallets w
                JOIN users u ON u.id = w.user_id
                WHERE {$where}
                ORDER BY w.balance DESC, w.created_at DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                'wallet_balances_' . date('Y-m-d') . '.csv',
                ['Wallet number', 'Label', 'User', 'Email', 'Balance (INR)', 'Currency', 'Status', 'Created'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            format_wallet_number($r['wallet_number']),
                            $r['label'] ?? '',
                            $r['user_name'],
                            $r['user_email'],
                            number_format((float) $r['balance'], 2, '.', ''),
                            $r['currency'],
                            $r['status'],
                            $r['created_at'],
                        ];
                    }
                })()
            );
        }

        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;
        $rows = Database::fetchAll($sql . " LIMIT {$perPage} OFFSET {$offset}", $params);
        $lastPage = (int) max(1, ceil(((int) $summary['total_wallets']) / $perPage));

        view('admin.reports.wallets', compact('search', 'summary', 'rows', 'page', 'lastPage'));
    }

    public function audit(): void
    {
        Auth::requireAdmin();
        $range  = parse_date_range();
        $action = trim((string) ($_GET['action'] ?? ''));

        $where = 'al.created_at >= :from AND al.created_at < :toex';
        $params = [':from' => $range['sqlFrom'], ':toex' => $range['sqlToExclusive']];
        if ($action !== '') {
            $where .= ' AND al.action LIKE :a';
            $params[':a'] = $action . '%';
        }

        $summary = Database::fetch(
            "SELECT COUNT(*) AS total_count, COUNT(DISTINCT al.actor_id) AS unique_actors
             FROM audit_logs al WHERE {$where}",
            $params
        ) ?: ['total_count' => 0, 'unique_actors' => 0];

        $actions = Database::fetchAll(
            "SELECT al.action, COUNT(*) AS c FROM audit_logs al WHERE {$where}
             GROUP BY al.action ORDER BY c DESC LIMIT 12",
            $params
        );

        $sql = "SELECT al.*, u.name AS actor_name, u.email AS actor_email
                FROM audit_logs al LEFT JOIN users u ON u.id = al.actor_id
                WHERE {$where}
                ORDER BY al.created_at DESC, al.id DESC";

        if (($_GET['export'] ?? '') === 'csv') {
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute($params);
            stream_csv(
                "audit_log_{$range['from']}_to_{$range['to']}.csv",
                ['Time', 'Actor', 'Email', 'Action', 'Target type', 'Target ID', 'IP', 'User agent', 'Payload'],
                (function () use ($stmt) {
                    while ($r = $stmt->fetch()) {
                        yield [
                            $r['created_at'],
                            $r['actor_name'] ?? '',
                            $r['actor_email'] ?? '',
                            $r['action'],
                            $r['target_type'] ?? '',
                            $r['target_id'] ?? '',
                            $r['ip'] ?? '',
                            $r['user_agent'] ?? '',
                            $r['payload_json'] ?? '',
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

        view('admin.reports.audit', compact('range', 'action', 'summary', 'actions', 'rows', 'page', 'lastPage'));
    }
}
