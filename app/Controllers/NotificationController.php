<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Services\NotificationService;

class NotificationController extends Controller
{
    public function index(): void
    {
        $notifications = NotificationService::forUser(auth_id(), 50);
        $this->view('notifications/index', [
            'pageTitle'    => 'Notifications',
            'notifications'=> $notifications,
        ]);
    }

    public function read(array $params): void
    {
        $this->requireCsrf();
        NotificationService::markRead((int) $params['id'], auth_id());
        $this->audit('notifications.read', 'Notifications', (int) $params['id'], 'Marked notification as read');
        redirect('notifications');
    }

    public function readAll(): void
    {
        $this->requireCsrf();
        NotificationService::markAllRead(auth_id());
        $this->audit('notifications.read_all', 'Notifications', null, 'Marked all notifications as read');
        flash('success', 'All notifications marked as read.');
        redirect('notifications');
    }
}