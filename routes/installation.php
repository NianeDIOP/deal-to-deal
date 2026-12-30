<?php

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

// Page d'installation des hébergements sans SSH. Désactivée tant que INSTALL_TOKEN est vide.
Route::get('/installation/{token}', [InstallController::class, 'show'])->where('token', '[A-Za-z0-9]{32,128}');
Route::post('/installation/{token}', [InstallController::class, 'run'])->where('token', '[A-Za-z0-9]{32,128}');
Route::post('/installation/{token}/admin', [InstallController::class, 'admin'])->where('token', '[A-Za-z0-9]{32,128}');
Route::post('/installation/{token}/fermer', [InstallController::class, 'close'])->where('token', '[A-Za-z0-9]{32,128}');
