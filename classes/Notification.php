<?php
/**
 * CampusCare - Notification Model
 */

declare(strict_types=1);

class Notification extends BaseModel
{
    protected string $table = 'notifications';

    public function create(
        int $userId,
        ?int $complaintId,
        string $title,
        string $message,
        string $type = 'info'
    ): bool {
        $allowedTypes = ['info', 'success', 'warning', 'danger'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'info';
        }
        return $this->execute(
            'INSERT INTO notifications (user_id, complaint_id, title, message, type, is_read)
             VALUES (:uid, :cid, :title, :msg, :type, 0)',
            [
                ':uid'   => $userId,
                ':cid'   => $complaintId,
                ':title' => mb_substr($title, 0, 150),
                ':msg'   => $message,
                ':type'  => $type,
            ]
        );
    }

    public function notifyAdmins(?int $complaintId, string $title, string $message, string $type = 'info'): void
    {
        $userModel = new User($this->db);
        foreach ($userModel->getAdminIds() as $adminId) {
            $this->create($adminId, $complaintId, $title, $message, $type);
        }
    }

    public function getUnreadCount(int $userId): int
    {
        return (int) $this->fetchScalar(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0',
            [':uid' => $userId]
        );
    }

    public function getByUser(int $userId, bool $unreadOnly = false, int $limit = 30): array
    {
        $where = $unreadOnly ? 'AND n.is_read = 0' : '';
        $sql = "SELECT n.*, c.ticket_number
                FROM notifications n
                LEFT JOIN complaints c ON c.id = n.complaint_id
                WHERE n.user_id = :uid {$where}
                ORDER BY n.created_at DESC, n.id DESC
                LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        return $this->execute(
            'UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid',
            [':id' => $notificationId, ':uid' => $userId]
        );
    }

    public function markAllRead(int $userId): bool
    {
        return $this->execute(
            'UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0',
            [':uid' => $userId]
        );
    }
}
