<?php

use App\Http\Controllers\MedicalAttachmentController;
use App\Http\Controllers\OnlineBookingController;
use App\Http\Controllers\PrintCashShiftController;
use App\Http\Controllers\PrintFinancialReportController;
use App\Http\Controllers\PrintInvoiceController;
use App\Http\Controllers\PrintPatientReportController;
use App\Http\Controllers\PrintPrescriptionController;
use App\Http\Controllers\WaitingRoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OnlineBookingController::class, 'index'])
    ->name('home');

Route::post('/appointments/book', [OnlineBookingController::class, 'store'])
    ->middleware(['throttle:10,1'])
    ->name('appointments.book');

Route::get('/appointments/confirmation/{appointment}', [OnlineBookingController::class, 'confirmation'])
    ->middleware(['signed'])
    ->name('appointments.confirmation');

Route::get('/appointments/track', [OnlineBookingController::class, 'track'])
    ->name('appointments.track');

Route::post('/appointments/{appointment}/cancel', [OnlineBookingController::class, 'cancel'])
    ->middleware(['signed'])
    ->name('appointments.cancel');

Route::get('/prescriptions/{prescription}/print', PrintPrescriptionController::class)
    ->name('prescriptions.print')
    ->middleware(['auth:admin']);

Route::get('/prescriptions/{prescription}/download-signed', [PrintPrescriptionController::class, 'signedDownload'])
    ->name('prescriptions.signed-download')
    ->middleware(['signed']);

Route::get('/waiting-room', [WaitingRoomController::class, 'display'])
    ->name('waiting-room.display');

Route::get('/waiting-room/state', [WaitingRoomController::class, 'state'])
    ->name('waiting-room.state');

Route::get('/invoices/{invoice}/print', PrintInvoiceController::class)
    ->name('invoices.print')
    ->middleware(['auth:admin']);

Route::get('/cash-shifts/{cashShift}/print', PrintCashShiftController::class)
    ->name('cash-shifts.print')
    ->middleware(['auth:admin']);

Route::get('/reports/financial/print', PrintFinancialReportController::class)
    ->name('reports.financial.print')
    ->middleware(['auth:admin']);

Route::get('/patients/{patient}/print-report', PrintPatientReportController::class)
    ->name('patients.print-report')
    ->middleware(['auth:admin']);

Route::get('/medical-attachments/{attachment}/view', [MedicalAttachmentController::class, 'view'])
    ->name('medical-attachments.view')
    ->middleware(['auth:admin']);

Route::get('/medical-attachments/{attachment}/download', [MedicalAttachmentController::class, 'download'])
    ->name('medical-attachments.download')
    ->middleware(['auth:admin']);
