<?php

use App\Http\Controllers\ItemFileController;
use App\Livewire\Admin\Departments\Create as CreateDepartment;
use App\Livewire\Admin\Departments\Edit as EditDepartment;
use App\Livewire\Admin\Departments\Index as DepartmentIndex;
use App\Livewire\Admin\Users\Create as CreateUser;
use App\Livewire\Admin\Users\Edit as EditUser;
use App\Livewire\Admin\Users\Index as UserIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Dashboard;
use App\Livewire\Requester\PurchaseRequests\Create as CreatePurchaseRequest;
use App\Livewire\Requester\PurchaseRequests\Edit as EditPurchaseRequest;
use App\Livewire\Requester\PurchaseRequests\Index as PurchaseRequestIndex;
use App\Livewire\Requester\PurchaseRequests\Show as ShowPurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('administrator')->group(function () {
        Route::get('/departments', DepartmentIndex::class)->name('departments.index');
        Route::get('/departments/create', CreateDepartment::class)->name('departments.create');
        Route::get('/departments/{department}/edit', EditDepartment::class)->name('departments.edit');

        Route::get('/users', UserIndex::class)->name('users.index');
        Route::get('/users/create', CreateUser::class)->name('users.create');
        Route::get('/users/{user}/edit', EditUser::class)->name('users.edit');
    });

    Route::middleware('requester')->group(function () {
        Route::get('/purchase-requests', PurchaseRequestIndex::class)->name('purchase-requests.index');
        Route::get('/purchase-requests/create', CreatePurchaseRequest::class)->name('purchase-requests.create');
        Route::get('/purchase-requests/{purchaseRequest}', ShowPurchaseRequest::class)->name('purchase-requests.show');
        Route::get('/purchase-requests/{purchaseRequest}/edit', EditPurchaseRequest::class)->name('purchase-requests.edit');
        Route::get('/purchase-request-items/{item}/file', ItemFileController::class)->name('purchase-requests.items.file');
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
