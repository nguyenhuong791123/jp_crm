<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\GuardianController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\BusinessFlowController;
use App\Http\Controllers\Api\OptionController;
use App\Http\Controllers\Api\ServerSettingController;
use App\Http\Controllers\Api\MailController;
use App\Http\Controllers\Api\HealthController;

// ヘルスチェック（認証不要）
Route::get('/health/ready', [HealthController::class, 'ready']);
Route::get('/health/live', [HealthController::class, 'ready']);

// 認証
Route::post('/auth/google', [AuthController::class, 'googleLogin']);
Route::post('/auth/demo', [AuthController::class, 'demoLogin']);

// 認証必須
Route::middleware('auth.google')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // ダッシュボード
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // ユーザー管理
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users/invite', [UserController::class, 'invite']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::post('/users/{id}/suspend', [UserController::class, 'suspend']);
    Route::post('/users/{id}/activate', [UserController::class, 'activate']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::post('/users/{id}/resend-invite', [UserController::class, 'resendInvite']);

    // 在籍生徒管理
    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{id}', [StudentController::class, 'show']);
    Route::put('/students/{id}', [StudentController::class, 'update']);
    Route::post('/students/{id}/status', [StudentController::class, 'changeStatus']);
    Route::delete('/students/{id}', [StudentController::class, 'destroy']);

    // 保護者管理
    Route::get('/guardians', [GuardianController::class, 'index']);
    Route::post('/guardians', [GuardianController::class, 'store']);
    Route::get('/guardians/{id}', [GuardianController::class, 'show']);
    Route::put('/guardians/{id}', [GuardianController::class, 'update']);
    Route::post('/guardians/{id}/status', [GuardianController::class, 'changeStatus']);
    Route::delete('/guardians/{id}', [GuardianController::class, 'destroy']);

    // ワークフロー (管理者のみ)
    Route::middleware('role:system_admin')->group(function () {
        Route::apiResource('/workflows', WorkflowController::class);
        Route::get('/workflows/{id}/states', [WorkflowController::class, 'states']);
        Route::get('/workflows/{id}/transitions', [WorkflowController::class, 'transitions']);

        // 業務フロー
        Route::apiResource('/business-flows', BusinessFlowController::class);

        // 選択肢管理
        Route::get('/options', [OptionController::class, 'index']);
        Route::get('/options/{groupId}', [OptionController::class, 'show']);
        Route::post('/options/{groupId}/items', [OptionController::class, 'addItem']);
        Route::put('/options/items/{itemId}', [OptionController::class, 'updateItem']);
        Route::delete('/options/items/{itemId}', [OptionController::class, 'deleteItem']);

        // サーバー設定
        Route::get('/server-settings', [ServerSettingController::class, 'index']);
        Route::post('/server-settings', [ServerSettingController::class, 'store']);
        Route::get('/server-settings/{id}', [ServerSettingController::class, 'show']);
        Route::put('/server-settings/{id}', [ServerSettingController::class, 'update']);
        Route::delete('/server-settings/{id}', [ServerSettingController::class, 'destroy']);
        Route::post('/server-settings/{id}/test', [ServerSettingController::class, 'test']);
    });

    // メール
    Route::get('/mail/status', [MailController::class, 'status']);
    Route::post('/mail/send', [MailController::class, 'send']);
});
