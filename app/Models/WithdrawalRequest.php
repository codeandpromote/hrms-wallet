<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class WithdrawalRequest
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM withdrawal_requests WHERE id = :id', [':id' => $id]);
    }

    public static function findWithJoins(int $id): ?array
    {
        return Database::fetch(
            'SELECT wr.*,
                    u.name  AS user_name, u.email AS user_email,
                    w.wallet_number, w.label AS wallet_label,
                    a.name  AS admin_name
             FROM withdrawal_requests wr
             JOIN users u   ON u.id = wr.user_id
             JOIN wallets w ON w.id = wr.wallet_id
             LEFT JOIN users a ON a.id = wr.decided_by_admin_id
             WHERE wr.id = :id',
            [':id' => $id]
        );
    }

    public static function pendingCount(): int
    {
        return (int) Database::fetch("SELECT COUNT(*) AS c FROM withdrawal_requests WHERE status = 'pending'")['c'];
    }

    public static function paginate(string $status, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where = '';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'declined'], true)) {
            $where = 'WHERE wr.status = :s';
            $params[':s'] = $status;
        }

        $total = (int) Database::fetch(
            "SELECT COUNT(*) AS c FROM withdrawal_requests wr {$where}",
            $params
        )['c'];

        $rows = Database::fetchAll(
            "SELECT wr.*,
                    u.name AS user_name, u.email AS user_email,
                    w.wallet_number, w.label AS wallet_label,
                    a.name AS admin_name
             FROM withdrawal_requests wr
             JOIN users u   ON u.id = wr.user_id
             JOIN wallets w ON w.id = wr.wallet_id
             LEFT JOIN users a ON a.id = wr.decided_by_admin_id
             {$where}
             ORDER BY wr.requested_at DESC, wr.id DESC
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

    public static function forUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = (int) Database::fetch(
            'SELECT COUNT(*) AS c FROM withdrawal_requests WHERE user_id = :u',
            [':u' => $userId]
        )['c'];

        $rows = Database::fetchAll(
            "SELECT wr.*, w.wallet_number, w.label AS wallet_label
             FROM withdrawal_requests wr
             JOIN wallets w ON w.id = wr.wallet_id
             WHERE wr.user_id = :u
             ORDER BY wr.requested_at DESC, wr.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            [':u' => $userId]
        );

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
            'lastPage' => (int) max(1, ceil($total / $perPage)),
        ];
    }

    public static function generateReference(): string
    {
        return 'WD-' . date('ym') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Atomically create a withdrawal request:
     *  - lock wallet row
     *  - verify balance >= amount
     *  - record a debit transaction (the "hold")
     *  - insert the withdrawal_requests row
     * Throws \RuntimeException on insufficient funds or invalid wallet.
     */
    public static function create(array $data): array
    {
        return Database::transaction(function (PDO $pdo) use ($data): array {
            $st = $pdo->prepare('SELECT id, user_id, balance, status FROM wallets WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $data['wallet_id']]);
            $wallet = $st->fetch();
            if (!$wallet)                                throw new \RuntimeException('Wallet not found.');
            if ((int) $wallet['user_id'] !== (int) $data['user_id']) throw new \RuntimeException('Wallet does not belong to this user.');
            if ($wallet['status'] !== 'active')          throw new \RuntimeException('Wallet is not active.');
            if (bccomp((string) $wallet['balance'], (string) $data['amount'], 4) < 0) {
                throw new \RuntimeException('Insufficient funds.');
            }

            $newBalance = bcsub((string) $wallet['balance'], (string) $data['amount'], 4);
            $reference  = self::generateReference();

            $pdo->prepare('UPDATE wallets SET balance = :b WHERE id = :id')
                ->execute([':b' => $newBalance, ':id' => $wallet['id']]);

            $insTx = $pdo->prepare(
                'INSERT INTO transactions (wallet_id, type, amount, balance_after, performed_by_admin_id, note, reference)
                 VALUES (:w, "debit", :a, :ba, NULL, :note, :ref)'
            );
            $insTx->execute([
                ':w'    => $wallet['id'],
                ':a'    => $data['amount'],
                ':ba'   => $newBalance,
                ':note' => 'Withdrawal request hold (' . $reference . ')',
                ':ref'  => $reference,
            ]);
            $holdTxId = (int) $pdo->lastInsertId();

            $insWr = $pdo->prepare(
                'INSERT INTO withdrawal_requests
                    (reference, user_id, wallet_id, amount, method, account_holder, account_info, user_note, status, hold_tx_id)
                 VALUES
                    (:ref, :u, :w, :a, :m, :ah, :ai, :note, "pending", :hold)'
            );
            $insWr->execute([
                ':ref'  => $reference,
                ':u'    => $data['user_id'],
                ':w'    => $wallet['id'],
                ':a'    => $data['amount'],
                ':m'    => $data['method'],
                ':ah'   => $data['account_holder'],
                ':ai'   => $data['account_info'],
                ':note' => $data['user_note'] ?? null,
                ':hold' => $holdTxId,
            ]);

            return [
                'id'        => (int) $pdo->lastInsertId(),
                'reference' => $reference,
                'amount'    => $data['amount'],
            ];
        });
    }

    public static function approve(int $requestId, int $adminId, ?string $adminNote = null): array
    {
        return Database::transaction(function (PDO $pdo) use ($requestId, $adminId, $adminNote): array {
            $st = $pdo->prepare('SELECT * FROM withdrawal_requests WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $requestId]);
            $wr = $st->fetch();
            if (!$wr) throw new \RuntimeException('Withdrawal request not found.');
            if ($wr['status'] !== 'pending') throw new \RuntimeException('This request is no longer pending.');

            $pdo->prepare(
                'UPDATE withdrawal_requests
                 SET status = "approved", decided_by_admin_id = :a, admin_note = :n, decided_at = NOW()
                 WHERE id = :id'
            )->execute([':a' => $adminId, ':n' => $adminNote, ':id' => $requestId]);

            return $wr;
        });
    }

    public static function decline(int $requestId, int $adminId, ?string $adminNote = null): array
    {
        return Database::transaction(function (PDO $pdo) use ($requestId, $adminId, $adminNote): array {
            $st = $pdo->prepare('SELECT * FROM withdrawal_requests WHERE id = :id FOR UPDATE');
            $st->execute([':id' => $requestId]);
            $wr = $st->fetch();
            if (!$wr) throw new \RuntimeException('Withdrawal request not found.');
            if ($wr['status'] !== 'pending') throw new \RuntimeException('This request is no longer pending.');

            $wst = $pdo->prepare('SELECT id, balance FROM wallets WHERE id = :id FOR UPDATE');
            $wst->execute([':id' => $wr['wallet_id']]);
            $wallet = $wst->fetch();
            if (!$wallet) throw new \RuntimeException('Underlying wallet missing.');

            $newBalance = bcadd((string) $wallet['balance'], (string) $wr['amount'], 4);

            $pdo->prepare('UPDATE wallets SET balance = :b WHERE id = :id')
                ->execute([':b' => $newBalance, ':id' => $wallet['id']]);

            $insTx = $pdo->prepare(
                'INSERT INTO transactions (wallet_id, type, amount, balance_after, performed_by_admin_id, note, reference)
                 VALUES (:w, "credit", :a, :ba, :admin, :note, :ref)'
            );
            $insTx->execute([
                ':w'     => $wallet['id'],
                ':a'     => $wr['amount'],
                ':ba'    => $newBalance,
                ':admin' => $adminId,
                ':note'  => 'Withdrawal ' . $wr['reference'] . ' declined — refund',
                ':ref'   => $wr['reference'],
            ]);
            $reverseTxId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'UPDATE withdrawal_requests
                 SET status = "declined", decided_by_admin_id = :a, admin_note = :n, decided_at = NOW(), reverse_tx_id = :rt
                 WHERE id = :id'
            )->execute([':a' => $adminId, ':n' => $adminNote, ':rt' => $reverseTxId, ':id' => $requestId]);

            return $wr;
        });
    }
}
