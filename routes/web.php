<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::inertia('/preview', 'Dashboard');
