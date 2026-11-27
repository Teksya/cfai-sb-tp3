<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Facades\Mail;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Models\VerificationCode;
use App\Models\VerificationPurpose;
use Core\Request;
use Core\Response;

final class AuthController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function loginPage(): Response
    {
        return view('auth.index', [
            'title' => 'Connexion',
            'tab' => 'login',
            'passwordReset' => $this->request->hasQuery('reset'),
        ]);
    }

    public function registerPage(): Response
    {
        return view('auth.index', [
            'title' => 'Inscription',
            'tab' => 'register',
            'passwordReset' => false,
        ]);
    }

    public function verifyPage(): Response
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null || $pending['purpose'] === VerificationPurpose::ResetPassword) {
            redirect('/login');
        }

        return view('auth.verify', [
            'title' => 'Vérification',
            'pending' => $pending,
        ]);
    }

    public function forgotPasswordPage(): Response
    {
        return view('auth.forgot-password', ['title' => 'Mot de passe oublié']);
    }

    public function resetPasswordPage(): Response
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null || $pending['purpose'] !== VerificationPurpose::ResetPassword) {
            redirect('/forgot-password');
        }

        return view('auth.reset-password', [
            'title' => 'Nouveau mot de passe',
            'email' => $pending['email'],
        ]);
    }

    public function me(): Response
    {
        json(['user' => Auth::user()]);
    }

    public function register(): Response
    {
        $data = $this->request->input();
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < config('admin.password_min_length')) {
            json(['error' => 'Nom, email valide et mot de passe de 8 caractères minimum sont requis.'], 422);
        }

        if (User::findByEmail($email) !== null) {
            json(['error' => 'Cet email est déjà utilisé.'], 409);
        }

        $userId = User::create($name, $email, password_hash($password, User::PASSWORD_ALGORITHM));
        $this->startVerification(['id' => $userId, 'name' => $name, 'email' => $email], VerificationPurpose::Register);

        json(['redirect' => '/verify'], 201);
    }

    public function login(): Response
    {
        $data = $this->request->input();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $ipAddress = $this->request->ip();
        $secondsToWait = LoginAttempt::secondsToWait($email, $ipAddress);

        if ($secondsToWait > 0) {
            $minutes = (int) ceil($secondsToWait / 60);
            json(['error' => "Trop de tentatives de connexion. Réessayez dans {$minutes} minute" . ($minutes > 1 ? 's.' : '.')], 429);
        }

        $user = User::findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            LoginAttempt::record($email, $ipAddress);
            json(['error' => 'Email ou mot de passe incorrect.'], 401);
        }

        LoginAttempt::clear($email);

        if (password_needs_rehash($user['password_hash'], User::PASSWORD_ALGORITHM)) {
            User::updatePassword($user['id'], password_hash($password, User::PASSWORD_ALGORITHM));
        }

        if ($user['email_verified_at'] === null) {
            $this->startVerification($user, VerificationPurpose::Register);
            json(['redirect' => '/verify']);
        }

        if ($user['two_factor_enabled']) {
            $this->startVerification($user, VerificationPurpose::Login);
            json(['redirect' => '/verify']);
        }

        Auth::login($user);
        AuditLog::record($user['id'], 'login');

        json(['redirect' => $this->homeFor($user)]);
    }

    public function verify(): Response
    {
        $pending = $_SESSION['pending'] ?? null;
        $code = trim((string) ($this->request->input()['code'] ?? ''));

        if ($pending === null || $pending['purpose'] === VerificationPurpose::ResetPassword) {
            json(['error' => 'Aucune vérification en cours.'], 400);
        }

        if (!VerificationCode::verify($pending['user_id'], $pending['purpose'], $code)) {
            json(['error' => 'Code invalide ou expiré.'], 422);
        }

        unset($_SESSION['pending']);
        $user = User::find($pending['user_id']);

        if ($pending['purpose'] === VerificationPurpose::Register) {
            User::markVerified($user['id']);
            Mail::send($user['email'], $user['name'], "Bienvenue à L'Atelier du Gier", 'welcome', ['name' => $user['name']]);
        }

        Auth::login($user);
        AuditLog::record($user['id'], 'login');

        json(['redirect' => $this->homeFor($user)]);
    }

    public function resend(): Response
    {
        $pending = $_SESSION['pending'] ?? null;

        if ($pending === null) {
            json(['error' => 'Aucune vérification en cours.'], 400);
        }

        if ($pending['user_id'] !== null) {
            if (VerificationCode::sentRecently($pending['user_id'], $pending['purpose'])) {
                json(['error' => 'Patientez une minute avant de demander un nouveau code.'], 429);
            }

            $this->startVerification(User::find($pending['user_id']), $pending['purpose']);
        }

        json(['message' => 'Un nouveau code vous a été envoyé.']);
    }

    public function forgotPassword(): Response
    {
        $email = strtolower(trim((string) ($this->request->input()['email'] ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            json(['error' => 'Adresse e-mail invalide.'], 422);
        }

        $user = User::findByEmail($email);

        if ($user === null) {
            // Même parcours qu'un compte existant, pour ne pas révéler quelles adresses sont inscrites.
            $_SESSION['pending'] = ['user_id' => null, 'purpose' => VerificationPurpose::ResetPassword, 'email' => $email];
        } else {
            $this->startVerification($user, VerificationPurpose::ResetPassword);
        }

        json(['redirect' => '/reset-password']);
    }

    public function resetPassword(): Response
    {
        $pending = $_SESSION['pending'] ?? null;
        $data = $this->request->input();
        $code = trim((string) ($data['code'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($pending === null || $pending['purpose'] !== VerificationPurpose::ResetPassword) {
            json(['error' => 'Aucune réinitialisation en cours.'], 400);
        }

        if (strlen($password) < config('admin.password_min_length')) {
            json(['error' => 'Le mot de passe doit faire 8 caractères minimum.'], 422);
        }

        if ($pending['user_id'] === null || !VerificationCode::verify($pending['user_id'], VerificationPurpose::ResetPassword, $code)) {
            json(['error' => 'Code invalide ou expiré.'], 422);
        }

        unset($_SESSION['pending']);
        User::updatePassword($pending['user_id'], password_hash($password, User::PASSWORD_ALGORITHM));
        User::markVerified($pending['user_id']);
        AuditLog::record($pending['user_id'], 'password_reset');

        json(['redirect' => '/login?reset=1']);
    }

    public function logout(): Response
    {
        Auth::logout();

        json(['redirect' => '/']);
    }

    // Après connexion : le panel pour un administrateur, le profil pour les autres comptes.
    private function homeFor(array $user): string
    {
        return $user['role'] === 'admin' ? '/admin' : '/profile';
    }

    private function startVerification(array $user, VerificationPurpose $purpose): void
    {
        $_SESSION['pending'] = ['user_id' => (int) $user['id'], 'purpose' => $purpose, 'email' => $user['email']];

        // Le code envoyé il y a moins d'une minute est encore valide : on évite de spammer la boîte mail.
        if (VerificationCode::sentRecently((int) $user['id'], $purpose)) {
            return;
        }

        [$subject, $intro] = $purpose->mail();
        $code = VerificationCode::create((int) $user['id'], $purpose);

        Mail::send($user['email'], $user['name'], $subject, 'code', [
            'name' => $user['name'],
            'intro' => $intro,
            'code' => $code,
        ]);
    }
}
