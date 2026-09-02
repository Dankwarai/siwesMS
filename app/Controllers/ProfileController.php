<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Services\UploadService;
use App\Services\Validator;

class ProfileController extends Controller
{
    public function show(): void
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [auth_id()]);
        $notifCount = \App\Services\NotificationService::unreadCount(auth_id());
        $this->view('profile/show', [
            'pageTitle' => 'My Profile',
            'user'      => $user,
            'notifCount'=> $notifCount,
        ]);
    }

    public function update(): void
    {
        $this->requireCsrf();
        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [auth_id()]);
        if (!$user) {
            abort(403, 'User not found.');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $theme = $_POST['theme'] ?? $user['theme'] ?? 'light';

        $v = Validator::make(['name' => $name, 'email' => $email])->required('name')->email('email');
        if ($v->fails()) {
            flash('error', array_values($v->errors())[0]);
            back('profile');
        }
        if ($email !== $user['email']) {
            $dup = Database::fetch('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, (int) $user['id']]);
            if ($dup) {
                flash('error', 'That email is already in use.');
                back('profile');
            }
        }

        $data = ['name' => $name, 'email' => $email, 'theme' => $theme];
        try {
            $avatar = UploadService::image('avatar', 'avatars');
            if ($avatar) {
                $data['avatar'] = $avatar;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        Database::update('users', $data, 'id = ?', [auth_id()]);
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['avatar'] = $data['avatar'] ?? $user['avatar'] ?? null;
        $_SESSION['user']['theme'] = $theme;

        $this->audit('profile.update', 'Profile', auth_id(), 'Updated profile');
        flash('success', 'Profile updated successfully.');
        redirect('profile');
    }
}