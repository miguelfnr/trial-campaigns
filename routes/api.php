<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ContactListController;
use App\Http\Controllers\Api\CampaignController;

Route::prefix('contacts')->group(function () {
    Route::get('/', [ContactController::class, 'index']);
    Route::post('/', [ContactController::class, 'store']);
    Route::put('/update/{contact}', [ContactController::class, 'update']);
    Route::delete('/delete/{contact}', [ContactController::class, 'destroy']);
    Route::post('{contact}/unsubscribe', [ContactController::class, 'unsubscribe']);
    Route::get('/all', [ContactController::class, 'allContacts']);
});

Route::prefix('contact-lists')->group(function () {
    Route::get('/', [ContactListController::class, 'index']);
    Route::post('/', [ContactListController::class, 'store']);
    Route::put('/update/{contactList}', [ContactListController::class, 'update']);
    Route::delete('/delete/{contactList}', [ContactListController::class, 'destroy']);
    Route::post('{list}/contacts', [ContactListController::class, 'addContact']);
});

Route::prefix('campaigns')->group(function () {
    Route::get('/', [CampaignController::class, 'index']);
    Route::post('/', [CampaignController::class, 'store']);
    Route::get('{campaign}', [CampaignController::class, 'show']);
    Route::put('/update/{campaign}', [CampaignController::class, 'update']);
    Route::delete('/delete/{campaign}', [CampaignController::class, 'destroy']);
    Route::post('{campaign}/dispatch', [CampaignController::class, 'dispatch']);
});
