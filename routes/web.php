<?php

declare(strict_types=1);

use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminMessageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DatabaseController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use Core\Router;

/** @var Router $router */

// Site public
$router->get('/', [PageController::class, 'home'])->name('home');
$router->get('/creations', [PageController::class, 'creations'])->name('creations');
$router->get('/article/{id}', [PageController::class, 'article']);
$router->get('/contact', [PageController::class, 'contact'])->name('contact');
$router->get('/legal', [PageController::class, 'legalNotice'])->name('legal');
$router->get('/terms', [PageController::class, 'terms'])->name('terms');
$router->get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// Compte : connexion, inscription, codes par e-mail
$router->get('/login', [AuthController::class, 'loginPage'])->name('login')->middleware('guest');
$router->get('/register', [AuthController::class, 'registerPage'])->name('register')->middleware('guest');
$router->get('/verify', [AuthController::class, 'verifyPage']);
$router->get('/forgot-password', [AuthController::class, 'forgotPasswordPage'])->name('forgot-password');
$router->get('/reset-password', [AuthController::class, 'resetPasswordPage']);

// Espace personnel
$router->get('/profile', [ProfileController::class, 'edit'])->name('profile')->middleware('auth');

// Panel d'administration
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function (Router $router): void {
    $router->get('/', [AdminController::class, 'dashboard'])->name('admin');
    $router->get('/articles', [AdminArticleController::class, 'index']);
    $router->get('/articles/new', [AdminArticleController::class, 'create']);
    $router->get('/articles/{id}/edit', [AdminArticleController::class, 'edit']);
    $router->get('/categories', [AdminCategoryController::class, 'index']);
    $router->get('/messages', [AdminMessageController::class, 'index']);
    $router->get('/messages/{id}', [AdminMessageController::class, 'show']);
    $router->get('/users', [AdminController::class, 'users']);
    $router->get('/password', [AdminController::class, 'password']);
    $router->get('/emails', [AdminController::class, 'emails']);
    $router->get('/maintenance', [MaintenanceController::class, 'index']);
    $router->get('/maintenance/system', [MaintenanceController::class, 'system']);
    $router->get('/maintenance/logs', [MaintenanceController::class, 'logs']);
    $router->get('/maintenance/backup', [MaintenanceController::class, 'backups']);
    $router->get('/maintenance/backup/{id}/download', [MaintenanceController::class, 'download']);
    $router->get('/database', [DatabaseController::class, 'show']);
});

// API JSON appelée par les formulaires (app.js) ; sans JavaScript, les mêmes routes redirigent vers une page.
$router->group(['prefix' => '/api'], function (Router $router): void {
    $router->get('/me', [AuthController::class, 'me']);
    $router->post('/auth/register', [AuthController::class, 'register']);
    $router->post('/auth/login', [AuthController::class, 'login']);
    $router->post('/auth/verify', [AuthController::class, 'verify']);
    $router->post('/auth/resend', [AuthController::class, 'resend']);
    $router->post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    $router->post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    $router->post('/auth/logout', [AuthController::class, 'logout']);
    $router->post('/contact', [ContactController::class, 'store']);

    $router->group(['middleware' => 'auth'], function (Router $router): void {
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/profile/password', [ProfileController::class, 'password']);
        $router->post('/profile/two-factor', [ProfileController::class, 'twoFactor']);
    });

    $router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function (Router $router): void {
        $router->post('/articles', [AdminArticleController::class, 'store']);
        $router->post('/articles/{id}', [AdminArticleController::class, 'update']);
        $router->post('/articles/{id}/toggle', [AdminArticleController::class, 'toggle']);
        $router->post('/articles/{id}/delete', [AdminArticleController::class, 'delete']);
        $router->post('/categories', [AdminCategoryController::class, 'store']);
        $router->post('/categories/{id}', [AdminCategoryController::class, 'rename']);
        $router->post('/categories/{id}/delete', [AdminCategoryController::class, 'delete']);
        $router->post('/messages/{id}/delete', [AdminMessageController::class, 'delete']);
        $router->post('/users/{id}/role', [AdminController::class, 'updateRole']);
        $router->post('/users/{id}/delete', [AdminController::class, 'deleteUser']);
        $router->post('/password', [AdminController::class, 'resetPassword']);
        $router->post('/emails/smtp', [AdminController::class, 'updateSmtp']);
        $router->post('/emails/test', [AdminController::class, 'sendTestEmail']);
        $router->post('/maintenance', [MaintenanceController::class, 'update']);
        $router->post('/maintenance/purge', [MaintenanceController::class, 'purge']);
        $router->post('/maintenance/backup', [MaintenanceController::class, 'createBackup']);
        $router->post('/maintenance/backup/{id}/delete', [MaintenanceController::class, 'deleteBackup']);
        $router->post('/database/optimize', [DatabaseController::class, 'optimize']);
    });
});
