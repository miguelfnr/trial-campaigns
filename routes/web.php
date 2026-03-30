<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/contacts', fn() => view('contacts'))->name('contacts.index');
Route::get('/lists', fn() => view('contacts-lists'))->name('lists.index');
Route::get('/campaigns', fn() => view('campaigns'))->name('campaigns.index');
