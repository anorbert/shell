<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvestmentController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PlatformControlController;
use App\Http\Controllers\Admin\ReferralAdminController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\WalletOperationsController;
use App\Http\Controllers\Admin\VisitorController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin', 'verified'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors.index');
    Route::get('/visitors/{visitor}', [VisitorController::class, 'show'])->whereNumber('visitor')->name('visitors.show');
    Route::get('/clients', [ClientController::class, 'index'])->name('clients');
    Route::get('/clients/{client}/wallets/{account}/statement', [ClientController::class, 'walletStatement'])->whereNumber('client')->whereNumber('account')->name('clients.wallets.statement');
    Route::post('/clients/{client}/trading-controls', [ClientController::class, 'updateTradingControls'])->whereNumber('client')->middleware('throttle:10,1')->name('clients.trading-controls');
    Route::post('/clients/{client}/verify-email', [ClientController::class, 'verifyEmail'])->whereNumber('client')->name('clients.verify-email');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->whereNumber('client')->name('clients.show');
    Route::get('/investments', [InvestmentController::class, 'index'])->name('investments.index');
    Route::post('/investments/packages', [InvestmentController::class, 'storePackage'])->middleware('throttle:10,1')->name('investments.packages.store');
    Route::put('/investments/packages/{package}', [InvestmentController::class, 'updatePackage'])->whereNumber('package')->middleware('throttle:10,1')->name('investments.packages.update');
    Route::post('/investments/applications/{application}/review', [InvestmentController::class, 'review'])->whereNumber('application')->middleware('throttle:10,1')->name('investments.applications.review');
    Route::post('/investments/applications/{application}/activate', [InvestmentController::class, 'activate'])->whereNumber('application')->middleware('throttle:5,1')->name('investments.applications.activate');
    Route::get('/investments/deposits/{deposit}/proof', [InvestmentController::class, 'paymentProof'])->whereNumber('deposit')->name('investments.deposits.proof');
    Route::post('/investments/deposits/{deposit}/review', [InvestmentController::class, 'reviewDeposit'])->whereNumber('deposit')->middleware('throttle:10,1')->name('investments.deposits.review');
    Route::get('/operations', OperationsController::class)->name('operations');
    Route::get('/referrals', [ReferralAdminController::class, 'index'])->name('referrals.index');
    Route::post('/referrals/settings', [ReferralAdminController::class, 'save'])->name('referrals.settings');
    Route::post('/referrals/{commission}/approve', [ReferralAdminController::class, 'approve'])->whereNumber('commission')->name('referrals.approve');
    Route::post('/referrals/{commission}/reject', [ReferralAdminController::class, 'reject'])->whereNumber('commission')->name('referrals.reject');
    Route::get('/wallet-operations', [WalletOperationsController::class, 'index'])->name('wallet-operations.index');
    Route::post('/wallet-operations/real-payout-reserve', [WalletOperationsController::class, 'fundPayoutReserve'])->middleware('throttle:5,1')->name('wallet-operations.reserve.fund');
    Route::get('/kyc', [WalletOperationsController::class, 'kycIndex'])->name('kyc.index');
    Route::get('/kyc/{submission}', [WalletOperationsController::class, 'kycShow'])->whereNumber('submission')->name('kyc.show');
    Route::post('/wallet-operations/methods', [WalletOperationsController::class, 'saveMethod'])->name('wallet-operations.methods.store');
    Route::post('/wallet-operations/methods/{method}', [WalletOperationsController::class, 'toggleMethod'])->whereNumber('method')->name('wallet-operations.methods.update');
    Route::post('/wallet-operations/{walletRequest}/confirm-deposit', [WalletOperationsController::class, 'confirmDeposit'])->whereNumber('walletRequest')->name('wallet-operations.deposit.confirm');
    Route::post('/wallet-operations/{walletRequest}/reject', [WalletOperationsController::class, 'reject'])->whereNumber('walletRequest')->name('wallet-operations.reject');
    Route::post('/wallet-operations/{walletRequest}/mark-paid', [WalletOperationsController::class, 'markPaid'])->whereNumber('walletRequest')->name('wallet-operations.withdrawal.paid');
    Route::post('/wallet-operations/kyc/{submission}', [WalletOperationsController::class, 'reviewKyc'])->whereNumber('submission')->name('wallet-operations.kyc.review');
    Route::get('/wallet-operations/kyc/{submission}/files/{kind}', [WalletOperationsController::class, 'kycDocument'])->whereNumber('submission')->name('wallet-operations.kyc.file');
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/messages', [SupportController::class, 'reply'])->middleware('throttle:20,1')->name('support.reply');
});
