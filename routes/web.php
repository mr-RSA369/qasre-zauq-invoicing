<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EventTypeController;
use App\Http\Controllers\HallController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ServiceDescriptionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TermsTemplateController;
use Illuminate\Support\Facades\Route;

Route::get('/.well-known/appspecific/com.chrome.devtools.json', fn () => response()->json([]));

Route::get('/', function () {
    return redirect()->route('invoices.index');
});

Route::resource('customers', CustomerController::class);
Route::resource('service-descriptions', ServiceDescriptionController::class)->except(['show', 'create', 'edit']);
Route::resource('terms', TermsTemplateController::class);
Route::resource('invoices', InvoiceController::class);
Route::post('invoices/{invoice}/accept', [InvoiceController::class, 'accept'])->name('invoices.accept');
Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
Route::get('sales', [SalesController::class, 'index'])->name('sales.index');

Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
Route::get('settings/logo', [SettingController::class, 'logo'])->name('settings.logo');
Route::resource('event-types', EventTypeController::class)->except(['create', 'edit', 'show']);
Route::resource('halls', HallController::class)->except(['create', 'edit', 'show']);
Route::get('settings/database/backup', [SettingController::class, 'backupDatabase'])->name('settings.database.backup');
Route::post('settings/database/restore', [SettingController::class, 'restoreDatabase'])->name('settings.database.restore');
