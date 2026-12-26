<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\LessonScheduleController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ReenrollController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\OptionController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\BusinessFlowController;
use App\Http\Controllers\ServerSettingController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HealthController;

// ヘルスチェック
Route::get('/health/live', [HealthController::class, 'live']);
Route::get('/health/ready', [HealthController::class, 'ready']);

// 認証
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/demo-login', [AuthController::class, 'demoLogin']);
    Route::middleware('auth.jwt')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
});

// 認証必須ルート
Route::middleware('auth.jwt')->group(function () {
    // ダッシュボード
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // メール
    Route::get('/mail/status', [MailController::class, 'status']);
    Route::post('/mail/send', [MailController::class, 'send']);

    // 生徒管理
    Route::apiResource('students', StudentController::class);
    Route::post('/students/{id}/status', [StudentController::class, 'changeStatus']);

    // 受講契約管理
    Route::apiResource('enrollments', EnrollmentController::class);
    Route::post('/enrollments/{id}/status', [EnrollmentController::class, 'changeStatus']);

    // 出欠管理
    Route::apiResource('attendances', AttendanceController::class);

    // 問い合わせ管理
    Route::apiResource('inquiries', InquiryController::class);
    Route::post('/inquiries/{id}/status', [InquiryController::class, 'changeStatus']);

    // 時間割・レッスン管理
    Route::apiResource('lesson-schedules', LessonScheduleController::class);
    Route::post('/lesson-schedules/{id}/status', [LessonScheduleController::class, 'changeStatus']);

    // テスト・成績管理
    Route::apiResource('grades', GradeController::class);
    Route::post('/grades/{id}/confirm', [GradeController::class, 'confirm']);

    // 月謝請求管理
    Route::apiResource('billings', BillingController::class);
    Route::post('/billings/{id}/status', [BillingController::class, 'changeStatus']);
    Route::post('/billings/{id}/payment', [BillingController::class, 'recordPayment']);

    // 再入塾申請管理
    Route::apiResource('reenrolls', ReenrollController::class);
    Route::post('/reenrolls/{id}/status', [ReenrollController::class, 'changeStatus']);

    // 講師管理
    Route::apiResource('instructors', InstructorController::class);

    // 教室・校舎管理
    Route::apiResource('classrooms', ClassroomController::class);

    // 選択肢管理
    Route::get('/options', [OptionController::class, 'groups']);
    Route::get('/options/{groupCode}', [OptionController::class, 'items']);
    Route::post('/options', [OptionController::class, 'createGroup']);
    Route::put('/options/{groupId}', [OptionController::class, 'updateGroup']);
    Route::post('/options/{groupId}/items', [OptionController::class, 'createItem']);
    Route::put('/options/{groupId}/items/{itemId}', [OptionController::class, 'updateItem']);
    Route::delete('/options/{groupId}/items/{itemId}', [OptionController::class, 'deleteItem']);

    // ワークフロー管理
    Route::apiResource('workflows', WorkflowController::class);
    Route::apiResource('workflows/{workflowId}/states', WorkflowController::class . '@states');
    Route::get('/workflows/{workflowId}/transitions', [WorkflowController::class, 'transitions']);

    // 業務フロー管理
    Route::apiResource('business-flows', BusinessFlowController::class);

    // サーバー設定（管理者のみ）
    Route::middleware('role:system_admin')->group(function () {
        Route::apiResource('server-settings', ServerSettingController::class);
        Route::post('/server-settings/{id}/test', [ServerSettingController::class, 'test']);
    });

    // ユーザー管理
    Route::apiResource('users', UserController::class);

    // 監査ログ
    Route::get('/audit-logs', [AuditLogController::class, 'index']);
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show']);
});