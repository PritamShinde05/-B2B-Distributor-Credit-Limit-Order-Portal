<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\LoginAttempt;
use App\Models\User;

class AuthController extends Controller
{
    public function home(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::dashboardUrl());
        }
        $this->redirect('/login');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::dashboardUrl());
        }

        $this->render('auth/login', [
            'title' => 'Sign In',
        ], 'guest');
    }

    public function login(): void
    {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $maxAttempts = (int) ($this->config['security']['login_max_attempts'] ?? 5);
        $windowMinutes = (int) ($this->config['security']['login_window_minutes'] ?? 15);

        $attemptModel = new LoginAttempt();
        $recentFailures = $attemptModel->countRecentFailures($email, $ip, $windowMinutes);

        if ($recentFailures >= $maxAttempts) {
            $msg = "Too many failed login attempts. Please wait {$windowMinutes} minutes before trying again.";
            if ($this->isAjax()) {
                $this->json(false, $msg, null, 429);
                return;
            }
            Auth::flash('danger', $msg);
            $this->redirect('/login');
        }

        $v = new Validator();
        $v->required('email', $email, 'Email')->email('email', $email, 'Email');
        $v->required('password', $password, 'Password');

        if ($v->fails()) {
            if ($this->isAjax()) {
                $this->json(false, $v->firstError(), ['errors' => $v->errors()], 422);
                return;
            }
            Auth::flash('danger', $v->firstError());
            $this->redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $attemptModel->recordFailure($email, $ip);
            $msg = 'Invalid email or password.';
            if ($this->isAjax()) {
                $this->json(false, $msg, null, 401);
                return;
            }
            Auth::flash('danger', $msg);
            $this->redirect('/login');
        }

        if ((int) $user['status'] !== 1) {
            $msg = 'Your account is inactive. Please contact the Administrator.';
            if ($this->isAjax()) {
                $this->json(false, $msg, null, 403);
                return;
            }
            Auth::flash('danger', $msg);
            $this->redirect('/login');
        }

        $attemptModel->clearFailures($email, $ip);
        Auth::login($user);

        $redirectUrl = Auth::dashboardUrl((string) $user['role']);
        if ($this->isAjax()) {
            $this->json(true, 'Login successful.', ['redirect_url' => $redirectUrl]);
            return;
        }
        $this->redirect($redirectUrl);
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::initSession((int) ($this->config['security']['session_idle_timeout'] ?? 1800));
        Auth::flash('info', 'You have been signed out securely.');
        $this->redirect('/login');
    }

    public function showChangePassword(): void
    {
        $this->render('auth/change_password', [
            'title' => 'Change Password',
        ]);
    }

    public function updatePassword(): void
    {
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $v = new Validator();
        $v->required('current_password', $current, 'Current Password')
          ->required('new_password', $newPass, 'New Password')
          ->minLength('new_password', $newPass, 8, 'New Password')
          ->required('confirm_password', $confirm, 'Confirm Password');

        if ($v->fails()) {
            Auth::flash('danger', $v->firstError());
            $this->redirect('/change-password');
        }

        if ($newPass !== $confirm) {
            Auth::flash('danger', 'New password and confirmation password do not match.');
            $this->redirect('/change-password');
        }

        $userModel = new User();
        $user = $userModel->findById((int) Auth::id());
        if (!$user || !password_verify($current, (string) $user['password_hash'])) {
            Auth::flash('danger', 'Your current password is incorrect.');
            $this->redirect('/change-password');
        }

        $userModel->updatePassword((int) $user['id'], $newPass);
        Auth::flash('success', 'Password updated successfully.');
        $this->redirect(Auth::dashboardUrl());
    }
}
