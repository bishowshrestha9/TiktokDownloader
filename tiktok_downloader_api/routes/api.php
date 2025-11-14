<?php 

use Illuminate\Support\Facades\Route;

Route::post('/download', [App\Http\Controllers\api\DownloadController::class, 'downloadTikTokVideo']);


