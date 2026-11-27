<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ServerController;
use Core\Router;

/** @var Router $router */

// Site public
$router->get('/', [PageController::class, 'home'])->name('home');
$router->get('/servers', [PageController::class, 'servers'])->name('servers');
$router->get('/servers/{id}', [PageController::class, 'server']);
$router->get('/legal', [PageController::class, 'legalNotice'])->name('legal');
$router->get('/terms', [PageController::class, 'terms'])->name('terms');
$router->get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// Compte : connexion, inscription, codes par e-mail
$router->get('/login', [AuthController::class, 'loginPage'])->name('login')->middleware('guest');
$router->get('/register', [AuthController::class, 'registerPage'])->name('register')->middleware('guest');
$router->get('/verify', [AuthController::class, 'verifyPage']);
$router->get('/forgot-password', [AuthController::class, 'forgotPasswordPage'])->name('forgot-password');
$router->get('/reset-password', [AuthController::class, 'resetPasswordPage']);

// Espace client
$router->group(['middleware' => 'auth'], function (Router $router): void {
    $router->get('/rentals', [RentalController::class, 'indexPage'])->name('rentals');
    $router->get('/rentals/{id}', [RentalController::class, 'showPage']);
    $router->get('/profile', [ProfileController::class, 'edit'])->name('profile');
});

// Panel d'administration
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function (Router $router): void {
    $router->get('/', [AdminController::class, 'dashboard'])->name('admin');
    $router->get('/users', [AdminController::class, 'users']);
    $router->get('/password', [AdminController::class, 'password']);
    $router->get('/emails', [AdminController::class, 'emails']);
    $router->get('/maintenance', [AdminController::class, 'maintenance']);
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
    $router->get('/servers', [ServerController::class, 'index']);
    $router->get('/servers/{id}', [ServerController::class, 'show']);

    $router->group(['middleware' => 'auth'], function (Router $router): void {
        $router->post('/profile', [ProfileController::class, 'update']);
        $router->post('/profile/password', [ProfileController::class, 'password']);
        $router->post('/profile/two-factor', [ProfileController::class, 'twoFactor']);
        $router->get('/rentals', [RentalController::class, 'index']);
        $router->post('/rentals', [RentalController::class, 'store']);
        $router->get('/rentals/{id}', [RentalController::class, 'show']);
        $router->post('/rentals/{id}/cancel', [RentalController::class, 'cancel']);
    });

    $router->group(['prefix' => '/admin', 'middleware' => ['auth', 'admin']], function (Router $router): void {
        $router->post('/users/{id}/role', [AdminController::class, 'updateRole']);
        $router->post('/users/{id}/delete', [AdminController::class, 'deleteUser']);
        $router->post('/password', [AdminController::class, 'resetPassword']);
        $router->post('/emails/smtp', [AdminController::class, 'updateSmtp']);
        $router->post('/emails/test', [AdminController::class, 'sendTestEmail']);
        $router->post('/maintenance', [AdminController::class, 'updateMaintenance']);
    });
});
