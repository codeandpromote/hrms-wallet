<?php
$title = 'Users';
$active = 'users';
/** @var array $list */
/** @var string $search */
/** @var string $role */
$content = function () use ($list, $search, $role) { ?>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-5">
        <form method="get" action="<?= url('admin/users') ?>" class="flex gap-2 w-full md:w-auto">
            <input class="input md:w-72" type="text" name="q" value="<?= e($search) ?>" placeholder="Search by name or email">
            <select class="select md:w-40" name="role">
                <option value="">All roles</option>
                <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Admin</option>
                <option value="user"<?= $role === 'user' ? ' selected' : '' ?>>User</option>
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>
        <a href="<?= url('admin/users/new') ?>" class="btn btn-primary">+ New user</a>
    </div>

    <div class="card overflow-hidden">
        <table class="data">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$list['rows']): ?>
                    <tr><td colspan="5" class="text-center py-8" style="color: var(--c-text-dim)">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $u): ?>
                <tr>
                    <td>
                        <div class="font-medium"><?= e($u['name']) ?></div>
                        <div class="text-xs" style="color: var(--c-text-dim)"><?= e($u['email']) ?></div>
                    </td>
                    <td><span class="badge badge-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><span class="badge badge-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                    <td class="text-xs" style="color: var(--c-text-soft)"><?= e($u['created_at']) ?></td>
                    <td class="text-right">
                        <a href="<?= url('admin/users/' . $u['id']) ?>" class="btn btn-secondary">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($list['lastPage'] > 1): ?>
    <div class="flex justify-between items-center mt-4 text-sm" style="color: var(--c-text-soft)">
        <div>Page <?= $list['page'] ?> of <?= $list['lastPage'] ?> · <?= number_format($list['total']) ?> total</div>
        <div class="flex gap-2">
            <?php $qs = http_build_query(array_filter(['q' => $search, 'role' => $role])); $sep = $qs ? '&' : ''; ?>
            <?php if ($list['page'] > 1): ?>
                <a class="btn btn-secondary" href="?<?= $qs . $sep ?>page=<?= $list['page'] - 1 ?>">← Prev</a>
            <?php endif; ?>
            <?php if ($list['page'] < $list['lastPage']): ?>
                <a class="btn btn-secondary" href="?<?= $qs . $sep ?>page=<?= $list['page'] + 1 ?>">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<?php };
require APP_PATH . '/Views/layouts/portal.php';
