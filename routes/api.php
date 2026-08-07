<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HeadquarterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\PlantSizeController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\AlertThresholdController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\AuthCodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransferImageController;

// ─── Públicas ─────────────────────────────────────────────────────────────────
Route::get('debug/connectivity', function () {
    $targets = [
        'smtp.gmail.com:587',
        'smtp.gmail.com:465',
        gethostbyname('smtp.gmail.com') . ':587',
        gethostbyname('smtp.gmail.com') . ':465',
        'smtp-relay.brevo.com:587',
        'smtp.sendgrid.net:587',
        'in-v3.mailjet.com:587',
        'api.resend.com:443',
        'api.brevo.com:443',
        'api.sendgrid.com:443',
        'api.mailjet.com:443',
    ];

    $results = [];

    foreach ($targets as $target) {
        $errno = 0;
        $errstr = '';
        $conn = @stream_socket_client($target, $errno, $errstr, 5, STREAM_CLIENT_CONNECT);

        $results[$target] = $conn
            ? ['ok' => true]
            : ['ok' => false, 'error' => $errstr];

        if ($conn) {
            fclose($conn);
        }
    }

    return response()->json([
        'gmail_ipv4' => gethostbyname('smtp.gmail.com'),
        'results'    => $results,
    ]);
});

Route::post('login',            [LoginController::class, 'login']);
Route::post('login/verify',     [LoginController::class, 'verifyLoginCode']);
Route::post('register',         [AuthCodeController::class, 'register']);
Route::get('public/headquarters', [HeadquarterController::class, 'publicIndex']);
Route::post('password/request', [AuthCodeController::class, 'requestPasswordReset']);
Route::post('password/reset',   [AuthCodeController::class, 'resetPassword']);
Route::post('verify/send',      [AuthCodeController::class, 'sendVerification']);
Route::post('verify/confirm',   [AuthCodeController::class, 'verifyAccount']);

// ─── Protegidas ───────────────────────────────────────────────────────────────
Route::middleware('auth.custom')->group(function () {

    Route::post('refresh', [LoginController::class, 'refresh']);
    Route::get('me',       [LoginController::class, 'me']);
    Route::post('logout',  [LoginController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::apiResource('users',       UserController::class);
    Route::apiResource('categories',  CategoryController::class);
    Route::apiResource('plant-sizes', PlantSizeController::class);
    Route::apiResource('stocks',      StockController::class);
    Route::apiResource('sales',       SaleController::class)->except(['update']);

    Route::apiResource('headquarters', HeadquarterController::class);
    Route::get('headquarters/{headquarter}/stocks', [StockController::class,  'indexByHeadquarter']);
    Route::get('headquarters/{headquarter}/sales',  [SaleController::class,   'indexByHeadquarter']);

    Route::apiResource('plants', PlantController::class);
    Route::get('plants/{plant}/sizes',  [PlantSizeController::class, 'indexByPlant']);
    Route::post('plants/{plant}/sizes', [PlantSizeController::class, 'store']);
    Route::get('plants/{plant}/stocks', [StockController::class,     'indexByPlant']);

    Route::apiResource('stock-movements', StockMovementController::class)->only(['index', 'store', 'show']);
    Route::get('stocks/{stock}/movements', [StockMovementController::class, 'indexByStock']);

    // ─── Transfers ────────────────────────────────────────────────────────────
    Route::apiResource('transfers', TransferController::class)->only(['index', 'store', 'show']);

    // Ruta principal de actualización de estado (PUT y PATCH sobre el recurso)
    Route::match(['put', 'patch'], 'transfers/{transfer}', [TransferController::class, 'updateStatus']);

    // Ruta alternativa explícita de estado
    Route::match(['post', 'put', 'patch'], 'transfers/{transfer}/status', [TransferController::class, 'updateStatus']);

    // Imágenes de traslados
    Route::get('transfers/{transfer}/images',              [TransferImageController::class, 'index']);
    Route::post('transfers/{transfer}/images',             [TransferImageController::class, 'store']);
    Route::delete('transfers/{transfer}/images/{image}',   [TransferImageController::class, 'destroy']);
    // ─────────────────────────────────────────────────────────────────────────

    Route::apiResource('alert-thresholds', AlertThresholdController::class);
    Route::apiResource('stock-alerts',     StockAlertController::class)->only(['index', 'show']);

    Route::post('password/change', [AuthCodeController::class, 'changePassword']);
});