<?php
declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\HomeController;
use App\Controllers\InstallController;
use App\Controllers\Auth\LoginController;
use App\Controllers\User\DashboardController as UserDashboard;
use App\Controllers\User\ProfileController as UserProfile;
use App\Controllers\User\WalletsController as UserWallets;
use App\Controllers\User\TransactionsController as UserTransactions;
use App\Controllers\User\WithdrawalsController as UserWithdrawals;
use App\Controllers\User\ReportsController as UserReports;
use App\Controllers\Admin\DashboardController as AdminDashboard;
use App\Controllers\Admin\UsersController as AdminUsers;
use App\Controllers\Admin\WalletsController as AdminWallets;
use App\Controllers\Admin\TransactionsController as AdminTransactions;
use App\Controllers\Admin\WithdrawalsController as AdminWithdrawals;
use App\Controllers\Admin\ReportsController as AdminReports;

// Public
$router->get('',           [HomeController::class, 'index']);
$router->get('install',    [InstallController::class, 'show']);
$router->post('install',   [InstallController::class, 'submit']);
$router->get('login',      [LoginController::class, 'show']);
$router->post('login',     [LoginController::class, 'submit']);
$router->post('logout',    [LoginController::class, 'logout']);

// Email change verification (link arrives by mail)
$router->get('verify-email/{token:[a-f0-9]{64}}', [UserProfile::class, 'verifyEmail']);

// User portal
$router->get('app',                        [UserDashboard::class, 'index']);
$router->get('app/profile',                [UserProfile::class, 'show']);
$router->post('app/profile',               [UserProfile::class, 'update']);
$router->post('app/profile/avatar',        [UserProfile::class, 'uploadAvatar']);
$router->post('app/profile/password',      [UserProfile::class, 'changePassword']);
$router->post('app/profile/email',         [UserProfile::class, 'requestEmailChange']);
$router->get('app/wallets',                [UserWallets::class, 'index']);
$router->post('app/wallets',               [UserWallets::class, 'create']);
$router->post('app/wallets/{id:\d+}/label',  [UserWallets::class, 'updateLabel']);
$router->post('app/wallets/{id:\d+}/delete', [UserWallets::class, 'delete']);
$router->get('app/wallets/{id:\d+}',          [UserTransactions::class, 'forWallet']);
$router->get('app/withdrawals',               [UserWithdrawals::class, 'index']);
$router->post('app/withdrawals',              [UserWithdrawals::class, 'store']);
$router->get('app/reports',                   [UserReports::class, 'index']);
$router->get('app/reports/transactions',      [UserReports::class, 'transactions']);
$router->get('app/reports/withdrawals',       [UserReports::class, 'withdrawals']);

// Admin portal
$router->get('admin',                          [AdminDashboard::class, 'index']);
$router->get('admin/users',                    [AdminUsers::class, 'index']);
$router->get('admin/users/new',                [AdminUsers::class, 'createForm']);
$router->post('admin/users',                   [AdminUsers::class, 'create']);
$router->get('admin/users/{id:\d+}',           [AdminUsers::class, 'show']);
$router->get('admin/users/{id:\d+}/edit',      [AdminUsers::class, 'editForm']);
$router->post('admin/users/{id:\d+}',          [AdminUsers::class, 'update']);
$router->post('admin/users/{id:\d+}/password', [AdminUsers::class, 'resetPassword']);
$router->post('admin/users/{id:\d+}/delete',   [AdminUsers::class, 'delete']);
$router->post('admin/users/{id:\d+}/wallets',  [AdminWallets::class, 'createForUser']);
$router->get('admin/wallets/{id:\d+}',         [AdminWallets::class, 'show']);
$router->post('admin/wallets/{id:\d+}/credit',[AdminWallets::class, 'credit']);
$router->post('admin/wallets/{id:\d+}/debit', [AdminWallets::class, 'debit']);
$router->get('admin/transactions',             [AdminTransactions::class, 'index']);
$router->get('admin/withdrawals',              [AdminWithdrawals::class, 'index']);
$router->post('admin/withdrawals/{id:\d+}/approve', [AdminWithdrawals::class, 'approve']);
$router->post('admin/withdrawals/{id:\d+}/decline', [AdminWithdrawals::class, 'decline']);
$router->get('admin/reports',                  [AdminReports::class, 'index']);
$router->get('admin/reports/transactions',     [AdminReports::class, 'transactions']);
$router->get('admin/reports/withdrawals',      [AdminReports::class, 'withdrawals']);
$router->get('admin/reports/wallets',          [AdminReports::class, 'wallets']);
$router->get('admin/reports/audit',            [AdminReports::class, 'audit']);
