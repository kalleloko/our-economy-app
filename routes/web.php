<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('/', Counter::class);
Route::get('/login', function (Request $request) {
    return view('livewire.home', ['name' => 'Logga in']);
});

Auth::routes();

Route::group(
    ['middleware' => 'auth'],
    function () {
        Route::get('/', [Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/upload', [Controllers\UploadTransactionsController::class, 'index'])->name('upload-page');
        Route::post('/upload', [Controllers\UploadTransactionsController::class, 'handle_upload_form'])->name('handle-upload-form');
        Route::get('/edit-transactions', [Controllers\EditTransactionController::class, 'index'])->name('edit-transactions');

        Route::get('/groups', [Controllers\GroupController::class, 'index'])->name('groups.index');
        Route::post('/groups', [Controllers\GroupController::class, 'store'])->name('groups.store');
        Route::get('/groups/{group}', [Controllers\GroupController::class, 'show'])->name('groups.show');
        Route::put('/groups/{group}', [Controllers\GroupController::class, 'update'])->name('groups.update');
        Route::delete('/groups/{group}', [Controllers\GroupController::class, 'destroy'])->name('groups.destroy');

        Route::post('/transactions/{transaction}', [Controllers\EditTransactionController::class, 'store'])->name('transactions.store');
    }
);
