<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Notification;

class NotificationController extends Controller
{
    public function index(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $notifModel = new Notification();
        $result = $notifModel->getAllForUser((int) Auth::id(), $page, 20);

        $this->render('common/notifications', [
            'title' => 'Notifications',
            'notifications' => $result['items'],
            'meta' => $result['meta'],
        ]);
    }

    public function unread(): void
    {
        $notifModel = new Notification();
        $data = $notifModel->getUnreadForUser((int) Auth::id(), 10);
        $this->json(true, 'Unread notifications fetched.', $data);
    }

    public function markRead(string $id): void
    {
        $notifModel = new Notification();
        $notifModel->markRead((int) $id, (int) Auth::id());

        if ($this->isAjax()) {
            $this->json(true, 'Notification marked as read.');
            return;
        }
        $this->redirect('/notifications');
    }

    public function markAllRead(): void
    {
        $notifModel = new Notification();
        $notifModel->markAllRead((int) Auth::id());

        if ($this->isAjax()) {
            $this->json(true, 'All notifications marked as read.');
            return;
        }
        Auth::flash('success', 'All notifications marked as read.');
        $this->redirect('/notifications');
    }
}
