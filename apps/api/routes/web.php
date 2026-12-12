<?php

use Illuminate\Support\Facades\Route;

/*
| Every app feature is served from routes/api.php behind auth:sanctum and
| role checks. Do not register resource routes here: the web group has no
| auth middleware, so they would be open to anyone.
*/

Route::get('/', fn () => response()->json([
    'name'   => config('app.name'),
    'status' => 'ok',
]));
