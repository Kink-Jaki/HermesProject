<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('app'));

Route::get('/{path}', fn () => view('app'))->where('path', '.*');
