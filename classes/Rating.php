<?php
/**
 * CampusCare - Rating Model
 * Mengelola penilaian bintang 1-5 & ulasan mahasiswa setelah pengaduan selesai.
 */

declare(strict_types=1);

class Rating extends BaseModel
{
    protected string $table = 'ratings';

    public function getByComplaint(int $complaintId): ?array
    {
        return $this->fetchOne(
            'SELECT r.*, u.name AS user_name, u.nim AS user_nim
             FROM ratings r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.complaint_id = :cid LIMIT 1',
            [':cid' => $complaintId]
        );
    }

    public function submit(int $complaintId, int $userId, int $score, string $review): array
    {
        if ($score < 1 || $score > 5) {
            return ['success' => false, 'message' => 'Rating harus bernilai antara 1 sampai 5 bintang.'];
        }

        $review = trim($review);
        $complaint = $this->fetchOne(
            'SELECT id, user_id, status, ticket_number FROM complaints WHERE id = :id LIMIT 1',
            [':id' => $complaintId]
        );

        if (!$complaint) {
            return ['success' => false, 'message' => 'Pengaduan tidak ditemukan.'];
        }
        if ((int) $complaint['user_id'] !== $userId) {
            return ['success' => false, 'message' => 'Anda tidak memiliki akses untuk menilai pengaduan ini.'];
        }
        if ($complaint['status'] !== 'Selesai') {
            return ['success' => false, 'message' => 'Penilaian hanya dapat diberikan pada pengaduan yang sudah selesai.'];
        }

        $existing = $this->getByComplaint($complaintId);
        if ($existing) {
            $this->execute(
                'UPDATE ratings SET rating = :rating, review = :review WHERE complaint_id = :cid',
                [':rating' => $score, ':review' => $review !== '' ? $review : null, ':cid' => $complaintId]
            );
            $msg = 'Rating dan ulasan Anda berhasil diperbarui.';
        } else {
            $this->execute(
                'INSERT INTO ratings (complaint_id, user_id, rating, review)
                 VALUES (:cid, :uid, :rating, :review)',
                [':cid' => $complaintId, ':uid' => $userId, ':rating' => $score, ':review' => $review !== '' ? $review : null]
            );
            $notif = new Notification($this->db);
            $notif->notifyAdmins(
                $complaintId,
                'Ulasan Baru Diterima',
                "Mahasiswa memberikan rating {$score}/5 bintang untuk pengaduan {$complaint['ticket_number']}.",
                'success'
            );
            $msg = 'Terima kasih! Rating dan ulasan Anda telah tersimpan.';
        }

        return ['success' => true, 'message' => $msg];
    }

    public function getSummary(): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM ratings'
        );
        $distRows = $this->fetchAll(
            'SELECT rating, COUNT(*) AS total FROM ratings GROUP BY rating'
        );
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($distRows as $dr) {
            $star = (int) $dr['rating'];
            if (isset($distribution[$star])) {
                $distribution[$star] = (int) $dr['total'];
            }
        }
        return [
            'total'        => (int) ($row['total'] ?? 0),
            'average'      => round((float) ($row['average'] ?? 0), 2),
            'distribution' => $distribution,
        ];
    }

    public function getAll(int $starFilter = 0): array
    {
        $params = [];
        $where = '';
        if ($starFilter >= 1 && $starFilter <= 5) {
            $where = 'WHERE r.rating = :star';
            $params[':star'] = $starFilter;
        }
        return $this->fetchAll(
            "SELECT r.*, c.ticket_number, c.title AS complaint_title, c.is_anonymous,
                    cat.name AS category_name, u.name AS user_name, u.nim AS user_nim, u.study_program,
                    t.name AS technician_name
             FROM ratings r
             INNER JOIN complaints c ON c.id = r.complaint_id
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN complaint_assignments ca ON ca.complaint_id = c.id AND ca.is_current = 1
             LEFT JOIN technicians t ON t.id = ca.technician_id
             {$where}
             ORDER BY r.created_at DESC",
            $params
        );
    }
}
