<?php

use App\Http\Controllers\Api\WhatsAppComplaintController;
use Illuminate\Support\Facades\Route;

Route::post('/integrations/whatsapp/customer-lookup', [WhatsAppComplaintController::class, 'lookup'])
    ->middleware('throttle:60,1')
    ->name('api.whatsapp.customer.lookup');

Route::get('/integrations/whatsapp/service-types', [WhatsAppComplaintController::class, 'serviceTypes'])
    ->middleware('throttle:60,1')
    ->name('api.whatsapp.service-types');

Route::post('/integrations/whatsapp/complaints', WhatsAppComplaintController::class)
    ->middleware('throttle:20,1')
    ->name('api.whatsapp.complaints.store');
