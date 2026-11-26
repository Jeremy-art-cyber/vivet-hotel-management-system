<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\Staff\AvailabilityController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\FrontDeskController;
use App\Http\Controllers\Staff\GuestController;
use App\Http\Controllers\Staff\PaymentController;
use App\Http\Controllers\Staff\ReservationController;
use App\Http\Controllers\Staff\RoomBoardController;
use Illuminate\Support\Facades\Route;

/*
| Guest-facing website (Guest/customer role — Section 3.7.1):
| view available rooms and submit a reservation request.
*/
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/api/availability', [SiteController::class, 'availability'])
    ->middleware('throttle:60,1')->name('site.availability');
Route::post('/reservation-request', [SiteController::class, 'requestReservation'])
    ->middleware('throttle:6,1')->name('site.request');

/* Authentication */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
| Hotel staff + administrator: guests, reservations, availability,
| check-in/check-out, payments and bills, dashboard.
*/
Route::middleware(['auth', 'role:admin,staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('guests', GuestController::class);

    Route::get('availability', [AvailabilityController::class, 'calendar'])->name('availability');
    Route::get('availability/rooms', [AvailabilityController::class, 'rooms'])->name('availability.rooms');

    Route::resource('reservations', ReservationController::class)->except('destroy');
    Route::post('reservations/{reservation}/confirm', [ReservationController::class, 'confirm'])->name('reservations.confirm');
    Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::get('reservations/{reservation}/bill', [ReservationController::class, 'bill'])->name('reservations.bill');

    Route::get('front-desk', [FrontDeskController::class, 'index'])->name('front-desk');
    Route::post('reservations/{reservation}/check-in', [FrontDeskController::class, 'checkIn'])->name('reservations.check-in');
    Route::post('reservations/{reservation}/check-out', [FrontDeskController::class, 'checkOut'])->name('reservations.check-out');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('reservations/{reservation}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('reservations/{reservation}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    Route::get('rooms', [RoomBoardController::class, 'index'])->name('rooms');
    Route::patch('rooms/{room}/status', [RoomBoardController::class, 'updateStatus'])->name('rooms.status');
});

/*
| Administrator only: user accounts and roles, room and room-type records,
| operational reports.
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::resource('room-types', RoomTypeController::class)->except('show');
    Route::resource('rooms', AdminRoomController::class)->except('show');
    Route::get('reports', [ReportController::class, 'index'])->name('reports');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});
