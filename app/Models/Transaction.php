<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Transaction
{
    /**
     * Credit a wallet inside a DB transaction.
     * - Locks the wallet row with FOR UPDATE
     * - Updates wallets.balance
     * - Inserts a transaction row with balance_after
     */
    public static function credit(int $walletId, string $amount, int $adminId, ?string $note = null, ?string $reference = null): array
    {
        return Database::transaction(function (PDO $pdo) use ($walletId, $amount, $adminId, $note, $reference): array {
            $st = $pdo->prepare('SELECT id, balance FROM wallets WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $walletId]);
            $wallet = $st->fetch();
            if (!$wallet) throw new \RuntimeException('Wallet not found.');

            $newBalance = bcadd((string) $wallet['balance'], $amount, 4);

            $upd = $pdo->prepare('UPDATE wallets SET balance = :b WHERE id = :id');
            $upd->execute([':b' => $newBalance, ':id' => $walletId]);

            $ins = $pdo->prepare(
                'INSERT INTO transactions (wallet_id, type, amount, balance_after, performed_by_admin_id, note, reference)
                 VALUES (:w, "credit", :a, :ba, :admin, :note, :ref)'
            );
            $ins->execute([
                ':w'     => $walletId,
                ':a'     => $amount,
                ':ba'    => $newBalance,
                ':admin' => $adminId,
                ':note'  => $note,
                ':ref'   => $reference,
            ]);
            $txId = (int) $pdo->lastInsertId();

            return [
                'id'            => $txId,
                'wallet_id'     => $walletId,
                'amount'        => $amount,
                'balance_after' => $newBalance,
            ];
        });
    }

    /**
     * Debit a wallet inside a DB transaction. Same locking pattern as credit().
     * Throws \RuntimeException('Insufficient funds.') if balance would go negative.
     */
    public static function debit(int $walletId, string $amount, int $adminId, ?string $note = null, ?string $reference = null): array
    {
        return Database::transaction(function (PDO $pdo) use ($walletId, $amount, $adminId, $note, $reference): array {
            $st = $pdo->prepare('SELECT id, balance FROM wallets WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $walletId]);
            $wallet = $st->fetch();
            if (!$wallet) throw new \RuntimeException('Wallet not found.');

            if (bccomp((string) $wallet['balance'], $amount, 4) < 0) {
                throw new \RuntimeException('Insufficient funds.');
            }

            $newBalance = bcsub((string) $wallet['balance'], $amount, 4);

            $upd = $pdo->prepare('UPDATE wallets SET balance = :b WHERE id = :id');
            $upd->execute([':b' => $newBalance, ':id' => $walletId]);

            $ins = $pdo->prepare(
                'INSERT INTO transactions (wallet_id, type, amount, balance_after, performed_by_admin_id, note, reference)
                 VALUES (:w, "debit", :a, :ba, :admin, :note, :ref)'
            );
            $ins->execute([
                ':w'     => $walletId,
                ':a'     => $amount,
                ':ba'    => $newBalance,
                ':admin' => $adminId,
                ':note'  => $note,
                ':ref'   => $reference,
            ]);
            $txId = (int) $pdo->lastInsertId();

            return [
                'id'            => $txId,
                'wallet_id'     => $walletId,
                'amount'        => $amount,
                'balance_after' => $newBalance,
            ];
        });
    }

    public static function forWallet(int $walletId, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $total = (int) Database::fetch(
            'SELECT COUNT(*) AS c FROM transactions WHERE wallet_id = :w',
            [':w' => $walletId]
        )['c'];

        $rows = Database::fetchAll(
            "SELECT t.*, u.name AS admin_name
             FROM transactions t
             LEFT JOIN users u ON u.id = t.performed_by_admin_id
             WHERE t.wallet_id = :w
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [':w' => $walletId]
        );

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
            'lastPage' => (int) max(1, ceil($total / $perPage)),
        ];
    }

    public static function globalPaginate(int $page = 1, int $perPage = 30, string $search = ''): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE w.wallet_number LIKE :s OR u.email LIKE :s OR u.name LIKE :s';
            $params[':s'] = '%' . $search . '%';
        }

        $total = (int) Database::fetch(
            "SELECT COUNT(*) AS c FROM transactions t
             JOIN wallets w ON w.id = t.wallet_id
             JOIN users u ON u.id = w.user_id
             {$where}",
            $params
        )['c'];

        $rows = Database::fetchAll(
            "SELECT t.*, w.wallet_number, w.label AS wallet_label,
                    u.name AS user_name, u.email AS user_email,
                    a.name AS admin_name
             FROM transactions t
             JOIN wallets w ON w.id = t.wallet_id
             JOIN users u ON u.id = w.user_id
             LEFT JOIN users a ON a.id = t.performed_by_admin_id
             {$where}
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
            'lastPage' => (int) max(1, ceil($total / $perPage)),
        ];
    }

    public static function recentForUser(int $userId, int $limit = 10): array
    {
        return Database::fetchAll(
            "SELECT t.*, w.wallet_number, w.label AS wallet_label
             FROM transactions t
             JOIN wallets w ON w.id = t.wallet_id
             WHERE w.user_id = :u
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT {$limit}",
            [':u' => $userId]
        );
    }

    public static function recentGlobal(int $limit = 10): array
    {
        return Database::fetchAll(
            "SELECT t.*, w.wallet_number, u.name AS user_name
             FROM transactions t
             JOIN wallets w ON w.id = t.wallet_id
             JOIN users u ON u.id = w.user_id
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT {$limit}"
        );
    }
}
