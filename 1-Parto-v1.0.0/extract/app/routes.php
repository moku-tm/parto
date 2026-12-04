<?php

use App\Controllers\AdminController;
use App\Controllers\AdminSubscriptionController;
use App\Controllers\AdminVerificationController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\DataController;
use App\Controllers\PublicController;
use App\Controllers\PwaController;
use App\Controllers\SubscriptionController;
use App\Controllers\VerificationController;

// صفحه‌های شهروندی برای همه آزاد است؛ اشتراک فقط برای پنل تخصصی است
$router->get('/', [PublicController::class, 'home']);
$router->get('/county/{slug}', [PublicController::class, 'county']);
$router->get('/alerts', [PublicController::class, 'alerts']);
$router->get('/support', [PublicController::class, 'support']);
$router->get('/survey', [PublicController::class, 'survey']);
$router->post('/survey', [PublicController::class, 'submitSurvey'], ['csrf']);
$router->get('/bill', [PublicController::class, 'bill']);
$router->get('/live', [PublicController::class, 'live']);
$router->get('/assistant', [PublicController::class, 'assistant']);
$router->get('/offline', [PublicController::class, 'offline']);
$router->get('/sw.js', [PwaController::class, 'serviceWorker']);
$router->get('/favicon.ico', [PwaController::class, 'favicon']);
$router->get('/robots.txt', [PwaController::class, 'robots']);
$router->get('/sitemap.xml', [PwaController::class, 'sitemap']);

$router->group(['middleware' => ['guest']], function ($router) {
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login'], ['csrf']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register'], ['csrf']);
});
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

// پنل نقش‌های تخصصی (مدیر برق، گاز، انرژی، ساختمان): یک داشبورد در ‎/panel‎، فقط مشاهده
// اشتراک، مدارک و دستیار بیرون از دروازهٔ اشتراک‌اند تا همیشه در دسترس باشند
$router->get('/panel/subscribe', [SubscriptionController::class, 'index'], ['auth']);
$router->post('/panel/subscribe/{id}', [SubscriptionController::class, 'checkout'], ['auth', 'csrf']);
$router->get('/panel/verify', [VerificationController::class, 'index'], ['auth']);
$router->post('/panel/verify', [VerificationController::class, 'upload'], ['auth', 'csrf']);
$router->get('/panel/assistant', [PublicController::class, 'assistant'], ['auth']);
$router->group(['prefix' => '/panel', 'middleware' => ['auth', 'panel']], function ($router) {
    $router->get('/', [AdminController::class, 'dashboard']);
    $router->get('/map', [AdminController::class, 'map']);
    $router->get('/simulator', [AdminController::class, 'simulator']);
    $router->post('/simulator/run', [AdminController::class, 'simulatorRun'], ['csrf']);
    $router->get('/alerts', [AdminController::class, 'alerts']);
    $router->get('/reports', [AdminController::class, 'reports']);
    $router->get('/reports/export', [AdminController::class, 'exportReport']);
    $router->get('/data', [DataController::class, 'index']);
    $router->get('/data/temp-peak', [DataController::class, 'tempPeak']);
    $router->get('/data/{kind}', [DataController::class, 'kind']);
});

// بازگشت از درگاه به نشست وابسته نیست؛ نشانی‌های قدیمی به پنل می‌روند
$router->get('/payment/callback', [SubscriptionController::class, 'callback']);
$router->get('/subscribe', [SubscriptionController::class, 'legacy'], ['auth']);
$router->get('/verify', [VerificationController::class, 'legacy'], ['auth']);

$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function ($router) {
    $router->get('/', [AdminController::class, 'dashboard']);
    $router->get('/map', [AdminController::class, 'map']);
    $router->get('/simulator', [AdminController::class, 'simulator']);
    $router->post('/simulator/run', [AdminController::class, 'simulatorRun'], ['csrf']);
    $router->get('/alerts', [AdminController::class, 'alerts']);
    $router->get('/reports', [AdminController::class, 'reports']);
    $router->get('/reports/export', [AdminController::class, 'exportReport']);
    $router->get('/data', [DataController::class, 'index']);
    $router->get('/data/temp-peak', [DataController::class, 'tempPeak']);
    $router->post('/alerts', [AdminController::class, 'storeAlert'], ['csrf']);
    $router->post('/alerts/{id}/end', [AdminController::class, 'endAlert'], ['csrf']);
    $router->get('/users', [AdminController::class, 'users']);
    $router->get('/users/export', [AdminController::class, 'exportSurvey']);
    $router->get('/assistant', [AdminController::class, 'assistant']);
    $router->get('/assistant/export', [AdminController::class, 'exportAssistant']);
    $router->post('/data/upload', [DataController::class, 'upload'], ['csrf']);
    $router->get('/data/preview/{token}', [DataController::class, 'preview']);
    $router->post('/data/commit/{token}', [DataController::class, 'commit'], ['csrf']);
    $router->post('/data/cancel/{token}', [DataController::class, 'cancel'], ['csrf']);
    $router->post('/data/model/{id}/activate', [DataController::class, 'activate'], ['csrf']);
    $router->get('/settings', [AdminController::class, 'settings']);
    $router->post('/settings/migrate', [AdminController::class, 'migrate'], ['csrf']);
    $router->post('/settings/grid', [AdminController::class, 'saveGrid'], ['csrf']);
    $router->post('/settings/grid/import', [AdminController::class, 'importGrid'], ['csrf']);
    $router->post('/settings/keys', [AdminController::class, 'saveKeys'], ['csrf']);
    $router->post('/settings/assistant', [AdminController::class, 'saveAssistant'], ['csrf']);
    $router->post('/settings/assistant/test', [AdminController::class, 'testAssistant'], ['csrf']);
    $router->post('/settings/shapes', [AdminController::class, 'importShapes'], ['csrf']);
    $router->post('/settings/refresh', [AdminController::class, 'refreshSources'], ['csrf']);
    $router->post('/settings/subregions', [AdminController::class, 'syncSubregions'], ['csrf']);
    $router->post('/settings/cache', [AdminController::class, 'clearCache'], ['csrf']);
    $router->post('/settings/reset', [AdminController::class, 'resetData'], ['csrf']);
    $router->post('/settings/live', [AdminController::class, 'saveLiveGoals'], ['csrf']);
    $router->get('/subscriptions', [AdminSubscriptionController::class, 'index']);
    $router->post('/subscriptions/settings', [AdminSubscriptionController::class, 'saveSettings'], ['csrf']);
    $router->post('/subscriptions/plans', [AdminSubscriptionController::class, 'savePlan'], ['csrf']);
    $router->post('/subscriptions/plans/{id}/toggle', [AdminSubscriptionController::class, 'togglePlan'], ['csrf']);
    $router->post('/subscriptions/grant', [AdminSubscriptionController::class, 'grant'], ['csrf']);
    $router->get('/data/{kind}', [DataController::class, 'kind']);
    $router->get('/verifications', [AdminVerificationController::class, 'index']);
    $router->get('/verifications/{id}/file', [AdminVerificationController::class, 'file']);
    $router->post('/verifications/{id}/approve', [AdminVerificationController::class, 'approve'], ['csrf']);
    $router->post('/verifications/{id}/reject', [AdminVerificationController::class, 'reject'], ['csrf']);
});

$router->group(['prefix' => '/api'], function ($router) {
    $router->get('/ping', [ApiController::class, 'ping']);
    $router->post('/assistant', [ApiController::class, 'assistant'], ['csrf']);
});
$router->group(['prefix' => '/api'], function ($router) {
    $router->get('/status', [ApiController::class, 'status']);
    $router->get('/live', [ApiController::class, 'live']);
    $router->get('/impact', [ApiController::class, 'impact']);
    $router->get('/forecast/{slug}', [ApiController::class, 'forecast']);
    $router->get('/subregions/{slug}', [ApiController::class, 'subregions']);
    $router->post('/support', [ApiController::class, 'support'], ['csrf']);
    $router->post('/locate', [ApiController::class, 'locate'], ['csrf']);
});
