<?php

use App\Http\Controllers\API\AiAssistantController;
use App\Http\Controllers\API\ApiKeyController;
use App\Http\Controllers\API\AuditController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\HealthController;
use App\Http\Controllers\API\MasterDataController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\RbacController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\TenantController;
use App\Http\Controllers\API\UxController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- Health Check (untuk monitoring & keep Supabase alive) ---
Route::get('/health', HealthController::class);

/*
|--------------------------------------------------------------------------
| API Routes - TEFA Polinela E-Commerce
|--------------------------------------------------------------------------
*/

// --- Public Routes (no auth required) ---
Route::get('/tenants', [TenantController::class, 'index']);
Route::get('/tenants/{slug}', [TenantController::class, 'show']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories-tree', [MasterDataController::class, 'categoryTree']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/master-data/products/export', [MasterDataController::class, 'exportProducts']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);
Route::post('/payments/webhook', [OrderController::class, 'paymentWebhook']);
Route::get('/docs', [ApiKeyController::class, 'docs']);
Route::get('/ux/translations', [UxController::class, 'translations']);

// --- API Versioning (v1 & v2, F139) ---
Route::prefix('v1')->group(function (): void {
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
});

Route::prefix('v2')->group(function (): void {
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
});

// --- Auth Public Routes ---
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-2fa', [AuthController::class, 'verifyTwoFactor']);
    Route::post('/magic-link', [AuthController::class, 'magicLinkRequest']);
    Route::post('/magic-link/verify', [AuthController::class, 'magicLinkVerify']);
    Route::post('/oauth/google', [AuthController::class, 'oauthGoogle']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// --- Protected Routes (requires Sanctum auth) ---
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::prefix('auth')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::post('/toggle-2fa', [AuthController::class, 'toggleTwoFactor']);
        Route::get('/sessions', [AuthController::class, 'sessions']);
        Route::post('/sessions/{sessionId}/trust', [AuthController::class, 'trustDevice']);
        Route::delete('/sessions/{sessionId}', [AuthController::class, 'revokeSession']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        Route::get('/login-history', [AuthController::class, 'loginHistory']);
        Route::post('/users/{userId}/status', [AuthController::class, 'setAccountStatus']);
    });

    Route::prefix('rbac')->group(function (): void {
        Route::get('/matrix', [RbacController::class, 'matrix']);
        Route::post('/role-changes', [RbacController::class, 'requestRoleChange']);
        Route::post('/role-changes/{requestId}/approve', [RbacController::class, 'approveRoleChange']);
    });

    Route::prefix('master-data')->group(function (): void {
        Route::post('/products/import', [MasterDataController::class, 'importProducts']);
        Route::post('/products/{productId}/restore', [MasterDataController::class, 'restoreProduct']);
        Route::get('/products/{productId}/versions', [MasterDataController::class, 'productVersions']);
        Route::post('/products/{productId}/rollback/{version}', [MasterDataController::class, 'rollbackProduct']);
    });

    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders/{orderNumber}/transition', [OrderController::class, 'transition']);

    Route::prefix('reports')->group(function (): void {
        Route::get('/summary', [ReportController::class, 'summary']);
        Route::get('/compare', [ReportController::class, 'compare']);
        Route::post('/saved-filters', [ReportController::class, 'saveFilter']);
    });

    Route::prefix('audit')->group(function (): void {
        Route::get('/logs', [AuditController::class, 'index']);
        Route::get('/alerts', [AuditController::class, 'alerts']);
    });

    Route::prefix('api-keys')->group(function (): void {
        Route::get('/', [ApiKeyController::class, 'index']);
        Route::post('/', [ApiKeyController::class, 'store']);
        Route::delete('/{id}', [ApiKeyController::class, 'destroy']);
    });

    Route::prefix('ai')->group(function (): void {
        Route::post('/ask', [AiAssistantController::class, 'ask']);
        Route::get('/logs', [AiAssistantController::class, 'logs']);
    });

    Route::prefix('ux')->group(function (): void {
        Route::get('/notifications', [UxController::class, 'notifications']);
        Route::post('/notifications/{id}/read', [UxController::class, 'markNotificationRead']);
        Route::post('/pii', [UxController::class, 'savePii']);
        Route::get('/pii', [UxController::class, 'getPii']);
        Route::get('/export-personal-data', [UxController::class, 'exportPersonalData']);
        Route::post('/comments', [UxController::class, 'addComment']);
    });
});
