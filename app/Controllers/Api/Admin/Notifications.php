<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class Notifications extends BaseController
{
    use ResponseTrait;

    public function getNotifications()
    {
        $session = session();
        if (!$session->get('admin_logged_in')) {
            return $this->respond(['error' => 'Unauthorized'], 403);
        }

        if (!class_exists('NotificationHelper')) {
            require_once ROOTPATH . 'includes/notification_helper.php';
        }

        $adminId = $session->get('admin_id');
        $unreadCount = \NotificationHelper::getUnreadCount($adminId, 'superadmin');
        $latest = \NotificationHelper::getLatest($adminId, 'superadmin', null, 5);

        return $this->respond([
            'success'       => true,
            'unread_count'  => $unreadCount,
            'notifications' => $latest
        ]);
    }
}
