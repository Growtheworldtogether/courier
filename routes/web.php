<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('home');
Route::get('/track/{number}', fn (string $number) => $number)->name('track.show');
