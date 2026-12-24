<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Services\AuthService;
use App\Services\Mailer;
use App\Services\Validator;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('auth/login', [], 'auth');
    }

    public function login(): void
    {
        $this->requireCsrf();

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);

        $v = Validator::make(['login' => $login, 'password' => $password])
            ->required('login', 'password');

        if ($v->fails()) {
            flash('error', 'Please fill in all fields.');
            back('login');
        }

        $result = AuthService::attempt($login, $password, $remember);

        if (!empty($result['error'])) {
            flash('error', $result['error']);
            back('login');
        }

        $this->audit('auth.login', 'Auth', null, "User logged in: {$login}");
        flash('success', 'Welcome back, ' . ($_SESSION['user']['name'] ?? '') . '!');

        if (!empty($_SESSION['expired'])) {
            unset($_SESSION['expired']);
        }
        redirect('dashboard');
    }

    public function logout(): void
    {
        $this->requireCsrf();
        $name = $_SESSION['user']['name'] ?? '';
        AuthService::logout();
        $this->audit('auth.logout', 'Auth', null, "User logged out: {$name}");
        flash('success', 'You have been logged out.');
        redirect('login');
    }

    public function showForgot(): void
    {
        $this->view('auth/forgot', [], 'auth');
    }

    public function forgot(): void
    {
        $this->requireCsrf();
        $email = trim((string) ($_POST['email'] ?? ''));
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        // Basic rate limiting: max 5 reset requests per email+ip per 15 min
        $recent = (int) Database::scalar(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = (SELECT id FROM users WHERE email = ?)
             AND created_at > (NOW() - INTERVAL 15 MINUTE)',
            [$email]
        );
        $recentIp = (int) Database::scalar(
            'SELECT COUNT(*) FROM audit_logs WHERE action = "auth.forgot" AND ip_address = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)',
            [$ip]
        );
        if ($recent >= 5 || $recentIp >= 10) {
            flash('error', 'Too many reset requests. Please try again later.');
            redirect('forgot-password');
        }

        $user = Database::fetch('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [$email]);

        // Always show a generic message to avoid user enumeration
        if ($user) {
            $token = bin2hex(random_bytes(32));
            Database::insert('password_resets', [
                'user_id'    => (int) $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ]);

            $resetUrl = url('reset-password/' . $token);
            $appName = (string) $this->setting('app.name', 'S&I IT Partners');
            $html = '<p>Hello ' . e($user['name']) . ',</p>'
                . '<p>We received a request to reset your password for the ' . e($appName) . ' account.</p>'
                . '<p><a href="' . e($resetUrl) . '">Reset your password</a></p>'
                . '<p>This link expires in 1 hour. If you did not request this, you can safely ignore this email.</p>';

            $sent = Mailer::send($user['email'], 'Reset your ' . $appName . ' password', $html, 'Reset password: ' . $resetUrl);

            $this->audit('auth.forgot', 'Auth', (int) $user['id'], 'Password reset requested.'
                . ($sent ? '' : ' (email send FAILED)'));
        } else {
            // Still record for IP rate limiting even for unknown accounts
            $this->audit('auth.forgot', 'Auth', null, 'Password reset requested for unknown email.');
        }

        flash('success', 'If that email exists in our system, a password reset link has been sent.');
        redirect('login');
    }

    public function showReset(array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        $row = Database::fetch(
            'SELECT pr.*, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ? AND pr.used = 0 AND pr.expires_at > NOW()',
            [hash('sha256', $token)]
        );
        if (!$row) {
            flash('error', 'This reset link is invalid or has expired.');
            redirect('forgot-password');
        }
        $this->view('auth/reset', ['token' => $token], 'auth');
    }

    public function reset(array $params): void
    {
        $this->requireCsrf();
        $token = (string) ($params['token'] ?? '');

        $row = Database::fetch(
            'SELECT pr.id, pr.user_id FROM password_resets pr
             WHERE pr.token_hash = ? AND pr.used = 0 AND pr.expires_at > NOW()',
            [hash('sha256', $token)]
        );
        if (!$row) {
            flash('error', 'This reset link is invalid or has expired.');
            redirect('forgot-password');
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $minLen = (int) $this->setting('security.password_min_length', 8) ?: 8;

        $v = Validator::make(['password' => $password])->minLength('password', $minLen);
        $firstError = $v->errors() ? array_values($v->errors())[0] : 'Please provide a valid password.';
        if ($v->fails() || $password !== $confirm) {
            flash('error', $password !== $confirm ? 'Passwords do not match.' : $firstError);
            back('reset-password/' . $token);
        }

        Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [(int) $row['user_id']]);
        Database::update('password_resets', ['used' => 1], 'id = ?', [(int) $row['id']]);

        $this->audit('auth.password_reset', 'Auth', (int) $row['user_id'], 'Password reset completed.');
        flash('success', 'Password updated. Please log in.');
        redirect('login');
    }

    public function changePassword(): void
    {
        $this->view('auth/change-password', ['pageTitle' => 'Change Password']);
    }

    public function updatePassword(): void
    {
        $this->requireCsrf();

        $current = (string) ($_POST['current_password'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');
        $minLen = (int) $this->setting('security.password_min_length', 8) ?: 8;

        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [auth_id()]);

        if (!$user || !password_verify($current, $user['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
            back('change-password');
        }

        if ($password === $current) {
            flash('error', 'Choose a password that is different from your current one.');
            back('change-password');
        }

        $v = Validator::make(['password' => $password])->minLength('password', $minLen);
        $firstError = $v->errors() ? array_values($v->errors())[0] : 'Please provide a valid password.';
        if ($v->fails() || $password !== $confirm) {
            flash('error', $password !== $confirm ? 'Passwords do not match.' : $firstError);
            back('change-password');
        }

        Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 0], 'id = ?', [auth_id()]);
        $_SESSION['must_change_password'] = false;
        $this->audit('auth.password_changed', 'Auth', auth_id(), 'Password changed.');

        flash('success', 'Password changed successfully.');
        redirect('dashboard');
    }
}