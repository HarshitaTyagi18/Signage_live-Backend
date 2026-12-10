<?php

use App\Http\Controllers\AdminClusterController;
use App\Http\Controllers\AdminDeviceController;
use App\Http\Controllers\DeviceController;
use App\Http\Middleware\AdminBasicAuth;
use App\Models\Device;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['status' => 'ok', 'message' => 'Screen Activation API is running']));
Route::get('/health', function () {
    Device::query()->select('id')->limit(1)->exists();

    return response()->json(['status' => 'ok', 'db' => 'up']);
});

Route::prefix('api/device')->middleware('throttle:120,1')->group(function (): void {
    Route::post('/register', [DeviceController::class, 'register']);
    Route::get('/status', [DeviceController::class, 'status']);
    Route::get('/content', [DeviceController::class, 'content']);
});

Route::prefix('admin')->middleware(AdminBasicAuth::class)->group(function (): void {
    Route::view('/', 'admin.dashboard');
    Route::view('/clusters', 'admin.clusters');
    Route::prefix('api')->middleware('throttle:120,1')->group(function (): void {
        Route::get('/devices', [AdminDeviceController::class, 'index']);
        Route::post('/activate', [AdminDeviceController::class, 'activate']);
        Route::post('/content', [AdminDeviceController::class, 'publish']);
        Route::post('/deactivate', [AdminDeviceController::class, 'deactivate']);
        Route::get('/clusters', [AdminClusterController::class, 'index']);
        Route::post('/clusters', [AdminClusterController::class, 'store']);
        Route::get('/clusters/{cluster}', [AdminClusterController::class, 'show']);
        Route::put('/clusters/{cluster}', [AdminClusterController::class, 'update']);
        Route::delete('/clusters/{cluster}', [AdminClusterController::class, 'destroy']);
        Route::post('/clusters/{cluster}/devices', [AdminClusterController::class, 'assign']);
        Route::delete('/clusters/{cluster}/devices', [AdminClusterController::class, 'remove']);
        Route::post('/clusters/content', [AdminClusterController::class, 'publish']);
        Route::post('/clusters/content/clear', [AdminClusterController::class, 'clear']);
    });
});
