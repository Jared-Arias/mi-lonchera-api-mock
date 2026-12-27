<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::get('/privacidad', function () {
    return view('legal-privacy');
});

Route::get('/terminos', function () {
    return view('legal-terms');
});
