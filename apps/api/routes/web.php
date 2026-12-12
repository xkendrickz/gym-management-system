<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('dashboard'); /* arahkan ke halaman dashboard */
});

// Every app feature is served from routes/api.php behind auth:sanctum and
// role checks. Do not register resource routes here: the web group has no
// auth middleware, so they would be open to anyone.