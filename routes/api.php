<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/check', function (Request $request) {
    return response()->json(['status' => 'API route is working']);
});
