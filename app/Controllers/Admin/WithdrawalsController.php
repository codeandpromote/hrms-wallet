<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\AuditLogger;
use App\Core\Validator;
use App\Models\WithdrawalRequest;

final class WithdrawalsController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $status = (string) ($_GET['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'approved', 'declined', 'all'], true)) $status = 'pending';
        $page = (int) ($_GET['page'] ?? 1);
        $list = WithdrawalRequest::paginate($status === 'all' ? '' : $status, $page);
        view('admin.withdrawals.index', compact('list', 'status'));
    }

    public function approve(string $id): void
    {
        Auth::requireAdmin();

        $v = new Validator($_POST);
        $v->maxLength('admin_note', 'Note', 500);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/withdrawals');
        }

        try {
            $wr = WithdrawalRequest::approve((int) $id, (int) Auth::id(), trim((string) ($_POST['admin_note'] ?? '')) ?: null);
        } catch (\PDOException $e) {
            error_log('[withdrawal.approve] PDO: ' . $e->getMessage());
            flash_set('error', 'Database error. The action did not complete.');
            redirect('admin/withdrawals');
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('admin/withdrawals');
        }

        AuditLogger::log('withdrawal.approve', 'withdrawal_request', (int) $id, [
            'reference' => $wr['reference'],
            'amount'    => $wr['amount'],
        ]);

        flash_set('success', 'Approved ' . $wr['reference'] . '.');
        redirect('admin/withdrawals');
    }

    public function decline(string $id): void
    {
        Auth::requireAdmin();

        $v = new Validator($_POST);
        $v->maxLength('admin_note', 'Reason', 500);
        if ($v->fails()) {
            $v->flashErrorsAndOld();
            redirect('admin/withdrawals');
        }

        try {
            $wr = WithdrawalRequest::decline((int) $id, (int) Auth::id(), trim((string) ($_POST['admin_note'] ?? '')) ?: null);
        } catch (\PDOException $e) {
            error_log('[withdrawal.decline] PDO: ' . $e->getMessage());
            flash_set('error', 'Database error. The action did not complete.');
            redirect('admin/withdrawals');
        } catch (\RuntimeException $e) {
            flash_set('error', $e->getMessage());
            redirect('admin/withdrawals');
        }

        AuditLogger::log('withdrawal.decline', 'withdrawal_request', (int) $id, [
            'reference' => $wr['reference'],
            'amount'    => $wr['amount'],
        ]);

        flash_set('success', 'Declined ' . $wr['reference'] . '. Funds returned to the wallet.');
        redirect('admin/withdrawals');
    }
}
