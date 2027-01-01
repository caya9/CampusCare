<?php
/**
 * CampusCare - Complaint Model
 * Core business logic: pembuatan pengaduan, validasi transisi status, penugasan teknisi,
 * upload bukti, diskusi pesan, deteksi laporan serupa, statistik & grafik dashboard.
 */

declare(strict_types=1);

class Complaint extends BaseModel
{
    protected string $table = 'complaints';

    public const STATUSES = [
        'Menunggu Verifikasi',
        'Perlu Informasi Tambahan',
        'Diproses',
        'Selesai',
        'Ditolak',
    ];

    /**
     * Aturan transisi status yang sah agar status tidak berubah sembarangan.
     */
    public const ALLOWED_TRANSITIONS = [
        'Menunggu Verifikasi'      => ['Perlu Informasi Tambahan', 'Diproses', 'Ditolak'],
        'Perlu Informasi Tambahan' => ['Menunggu Verifikasi', 'Diproses', 'Ditolak'],
        'Diproses'                 => ['Diproses', 'Perlu Informasi Tambahan', 'Selesai', 'Ditolak'],
        'Selesai'                  => [],
        'Ditolak'                  => [],
    ];

    /**
     * Membuat nomor pengaduan otomatis yang unik (CC-YYYYMM-XXXX).
     */
    public function generateTicketNumber(): string
    {
        $prefix = 'CC-' . date('Ym') . '-';
        $lastTicket = $this->fetchScalar(
            'SELECT ticket_number FROM complaints WHERE ticket_number LIKE :prefix ORDER BY id DESC LIMIT 1',
            [':prefix' => $prefix . '%']
        );

        $nextSeq = 1;
        if (is_string($lastTicket) && strlen($lastTicket) > strlen($prefix)) {
            $seqPart = (int) substr($lastTicket, strlen($prefix));
            $nextSeq = $seqPart + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Cek apakah terdapat pengaduan aktif serupa (kategori + gedung + ruangan).
     */
    public function findSimilar(int $categoryId, int $buildingId, string $room): array
    {
        $room = trim($room);
        if ($categoryId <= 0 || $buildingId <= 0 || $room === '') {
            return [];
        }

        return $this->fetchAll(
            "SELECT c.id, c.ticket_number, c.title, c.room, c.floor, c.status, c.created_at,
                    cat.name AS category_name, b.code AS building_code
             FROM complaints c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN buildings b ON b.id = c.building_id
             WHERE c.category_id = :cat
               AND c.building_id = :bld
               AND (LOWER(c.room) = LOWER(:room_exact) OR LOWER(c.room) LIKE LOWER(:room_like))
               AND c.status IN ('Menunggu Verifikasi', 'Perlu Informasi Tambahan', 'Diproses')
             ORDER BY c.created_at DESC
             LIMIT 3",
            [
                ':cat'        => $categoryId,
                ':bld'        => $buildingId,
                ':room_exact' => $room,
                ':room_like'  => '%' . $room . '%',
            ]
        );
    }

    /**
     * Membuat pengaduan baru beserta bukti awal, status history, dan notifikasi otomatis.
     */
    public function create(int $userId, array $data, ?array $photoFile = null): array
    {
        $categoryId     = (int) ($data['category_id'] ?? 0);
        $buildingId     = (int) ($data['building_id'] ?? 0);
        $floor          = trim((string) ($data['floor'] ?? ''));
        $room           = trim((string) ($data['room'] ?? ''));
        $locationDetail = trim((string) ($data['location_detail'] ?? ''));
        $title          = trim((string) ($data['title'] ?? ''));
        $description    = trim((string) ($data['description'] ?? ''));
        $isAnonymous    = !empty($data['is_anonymous']) ? 1 : 0;

        if ($categoryId <= 0 || $buildingId <= 0) {
            return ['success' => false, 'message' => 'Kategori fasilitas dan gedung wajib dipilih.'];
        }
        if ($floor === '' || $room === '') {
            return ['success' => false, 'message' => 'Lantai dan ruangan wajib diisi.'];
        }
        if (mb_strlen($title) < 5 || mb_strlen($title) > 160) {
            return ['success' => false, 'message' => 'Judul pengaduan harus antara 5 hingga 160 karakter.'];
        }
        if (mb_strlen($description) < 15) {
            return ['success' => false, 'message' => 'Deskripsi pengaduan minimal 15 karakter agar mudah diverifikasi.'];
        }

        // Upload foto terlebih dahulu jika ada
        $uploaded = null;
        if ($photoFile && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploader = new Uploader();
            $uploaded = $uploader->uploadImage($photoFile, 'complaints');
            if (!$uploaded['success']) {
                return ['success' => false, 'message' => $uploaded['error'] ?? 'Upload foto gagal.'];
            }
        }

        try {
            $this->db->beginTransaction();

            $ticket = $this->generateTicketNumber();
            $this->execute(
                'INSERT INTO complaints (
                    ticket_number, user_id, category_id, building_id, floor, room,
                    location_detail, title, description, is_anonymous, status, progress
                ) VALUES (
                    :ticket, :uid, :cat, :bld, :floor, :room,
                    :detail, :title, :desc, :anon, "Menunggu Verifikasi", 0
                )',
                [
                    ':ticket' => $ticket,
                    ':uid'    => $userId,
                    ':cat'    => $categoryId,
                    ':bld'    => $buildingId,
                    ':floor'  => $floor,
                    ':room'   => $room,
                    ':detail' => $locationDetail !== '' ? $locationDetail : null,
                    ':title'  => $title,
                    ':desc'   => $description,
                    ':anon'   => $isAnonymous,
                ]
            );

            $complaintId = (int) $this->db->lastInsertId();

            if ($uploaded && !empty($uploaded['path'])) {
                $this->execute(
                    'INSERT INTO complaint_evidence (complaint_id, uploaded_by, evidence_type, file_path, original_name, file_size, mime_type, caption)
                     VALUES (:cid, :uid, "awal", :path, :orig, :size, :mime, :caption)',
                    [
                        ':cid'     => $complaintId,
                        ':uid'     => $userId,
                        ':path'    => $uploaded['path'],
                        ':orig'    => $uploaded['original_name'],
                        ':size'    => $uploaded['size'],
                        ':mime'    => $uploaded['mime'],
                        ':caption' => 'Foto bukti awal dari pelapor',
                    ]
                );
            }

            // Catat riwayat status awal
            $this->execute(
                'INSERT INTO complaint_status_history (complaint_id, changed_by, old_status, new_status, progress_value, note)
                 VALUES (:cid, :uid, NULL, "Menunggu Verifikasi", 0, :note)',
                [
                    ':cid'  => $complaintId,
                    ':uid'  => $userId,
                    ':note' => $isAnonymous
                        ? 'Pengaduan anonim berhasil dikirim oleh mahasiswa.'
                        : 'Pengaduan berhasil dikirim oleh mahasiswa.',
                ]
            );

            // Notifikasi untuk mahasiswa & admin
            $notif = new Notification($this->db);
            $notif->create(
                $userId,
                $complaintId,
                'Pengaduan Berhasil Dikirim',
                "Pengaduan Anda ({$ticket}) telah diterima dan sedang menunggu verifikasi petugas.",
                'info'
            );

            $userRow = $this->fetchOne('SELECT name FROM users WHERE id = :id LIMIT 1', [':id' => $userId]);
            $reporterLabel = $isAnonymous ? 'Mahasiswa (Anonim)' : ($userRow['name'] ?? 'Mahasiswa');
            $notif->notifyAdmins(
                $complaintId,
                'Pengaduan Baru Masuk',
                "Terdapat pengaduan baru {$ticket} ({$title}) dari {$reporterLabel}.",
                'info'
            );

            $this->db->commit();

            return [
                'success'       => true,
                'id'            => $complaintId,
                'ticket_number' => $ticket,
                'message'       => "Pengaduan berhasil dikirim dengan nomor tiket {$ticket}.",
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($uploaded && !empty($uploaded['path'])) {
                (new Uploader())->deleteFile($uploaded['path']);
            }
            error_log('[CampusCare Create Complaint Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan pengaduan. Silakan coba lagi.'];
        }
    }

    /**
     * Daftar pengaduan dengan filter, pencarian, dan pagination.
     */
    public function getPaginated(array $filters = [], int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $whereParts = [];
        $params = [];

        if (!empty($filters['user_id'])) {
            $whereParts[] = 'c.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], self::STATUSES, true)) {
            $whereParts[] = 'c.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $whereParts[] = 'c.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['building_id'])) {
            $whereParts[] = 'c.building_id = :building_id';
            $params[':building_id'] = (int) $filters['building_id'];
        }
        if (!empty($filters['date_from'])) {
            $whereParts[] = 'DATE(c.created_at) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $whereParts[] = 'DATE(c.created_at) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['q'])) {
            $kw = '%' . trim((string) $filters['q']) . '%';
            $whereParts[] = '(c.ticket_number LIKE :q1 OR c.title LIKE :q2 OR c.room LIKE :q3 OR u.name LIKE :q4)';
            $params[':q1'] = $kw;
            $params[':q2'] = $kw;
            $params[':q3'] = $kw;
            $params[':q4'] = $kw;
        }

        $whereSql = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';

        $countSql = "SELECT COUNT(*)
                     FROM complaints c
                     INNER JOIN users u ON u.id = c.user_id
                     {$whereSql}";
        $total = (int) $this->fetchScalar($countSql, $params);

        $dataSql = "SELECT c.*,
                           u.name AS reporter_name, u.nim AS reporter_nim, u.study_program AS reporter_prodi,
                           cat.name AS category_name, cat.icon AS category_icon,
                           b.code AS building_code, b.name AS building_name,
                           t.name AS technician_name, t.unit AS technician_unit,
                           r.rating AS rating_score
                    FROM complaints c
                    INNER JOIN users u ON u.id = c.user_id
                    INNER JOIN categories cat ON cat.id = c.category_id
                    INNER JOIN buildings b ON b.id = c.building_id
                    LEFT JOIN complaint_assignments ca ON ca.complaint_id = c.id AND ca.is_current = 1
                    LEFT JOIN technicians t ON t.id = ca.technician_id
                    LEFT JOIN ratings r ON r.complaint_id = c.id
                    {$whereSql}
                    ORDER BY c.created_at DESC, c.id DESC
                    LIMIT :lim OFFSET :off";

        $stmt = $this->db->prepare($dataSql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * Ambil detail lengkap satu pengaduan beserta bukti, penugasan, riwayat, pesan, dan rating.
     * Jika $restrictUserId diberikan, validasi kepemilikan pengaduan.
     */
    public function getDetail(int $id, ?int $restrictUserId = null): ?array
    {
        $sql = "SELECT c.*,
                       u.name AS reporter_name, u.nim AS reporter_nim, u.email AS reporter_email,
                       u.phone AS reporter_phone, u.study_program AS reporter_prodi, u.avatar AS reporter_avatar,
                       cat.name AS category_name, cat.icon AS category_icon,
                       b.code AS building_code, b.name AS building_name
                FROM complaints c
                INNER JOIN users u ON u.id = c.user_id
                INNER JOIN categories cat ON cat.id = c.category_id
                INNER JOIN buildings b ON b.id = c.building_id
                WHERE c.id = :id LIMIT 1";
        $complaint = $this->fetchOne($sql, [':id' => $id]);

        if (!$complaint) {
            return null;
        }
        if ($restrictUserId !== null && (int) $complaint['user_id'] !== $restrictUserId) {
            return null;
        }

        $complaint['evidence'] = $this->fetchAll(
            'SELECT e.*, u.name AS uploader_name, u.role AS uploader_role
             FROM complaint_evidence e
             INNER JOIN users u ON u.id = e.uploaded_by
             WHERE e.complaint_id = :cid
             ORDER BY e.created_at ASC, e.id ASC',
            [':cid' => $id]
        );

        $complaint['assignment'] = $this->fetchOne(
            'SELECT ca.*, t.name AS technician_name, t.unit AS technician_unit,
                    t.phone AS technician_phone, t.email AS technician_email, t.specialty AS technician_specialty,
                    u.name AS assigned_by_name
             FROM complaint_assignments ca
             INNER JOIN technicians t ON t.id = ca.technician_id
             INNER JOIN users u ON u.id = ca.assigned_by
             WHERE ca.complaint_id = :cid AND ca.is_current = 1
             ORDER BY ca.id DESC LIMIT 1',
            [':cid' => $id]
        );

        $complaint['assignment_history'] = $this->fetchAll(
            'SELECT ca.*, t.name AS technician_name, t.unit AS technician_unit, u.name AS assigned_by_name
             FROM complaint_assignments ca
             INNER JOIN technicians t ON t.id = ca.technician_id
             INNER JOIN users u ON u.id = ca.assigned_by
             WHERE ca.complaint_id = :cid
             ORDER BY ca.assigned_at DESC, ca.id DESC',
            [':cid' => $id]
        );

        $complaint['history'] = $this->fetchAll(
            'SELECT h.*, u.name AS actor_name, u.role AS actor_role
             FROM complaint_status_history h
             INNER JOIN users u ON u.id = h.changed_by
             WHERE h.complaint_id = :cid
             ORDER BY h.created_at DESC, h.id DESC',
            [':cid' => $id]
        );

        $complaint['messages'] = $this->fetchAll(
            'SELECT m.*, u.name AS sender_name, u.role AS sender_role, u.avatar AS sender_avatar
             FROM messages m
             INNER JOIN users u ON u.id = m.sender_id
             WHERE m.complaint_id = :cid
             ORDER BY m.created_at ASC, m.id ASC',
            [':cid' => $id]
        );

        $complaint['rating'] = (new Rating($this->db))->getByComplaint($id);

        return $complaint;
    }

    /**
     * Cek apakah transisi status dari $from ke $to diperbolehkan.
     */
    public function canTransition(string $from, string $to): bool
    {
        return isset(self::ALLOWED_TRANSITIONS[$from]) && in_array($to, self::ALLOWED_TRANSITIONS[$from], true);
    }

    /**
     * Pembaruan status & progres oleh Admin/Petugas dengan validasi transisi ketat.
     */
    public function updateStatus(int $complaintId, int $adminId, string $newStatus, array $payload = []): array
    {
        $complaint = $this->findById($complaintId);
        if (!$complaint) {
            return ['success' => false, 'message' => 'Pengaduan tidak ditemukan.'];
        }

        $oldStatus = (string) $complaint['status'];
        if (!$this->canTransition($oldStatus, $newStatus)) {
            return [
                'success' => false,
                'message' => "Perubahan status dari '{$oldStatus}' ke '{$newStatus}' tidak diperbolehkan.",
            ];
        }

        $note            = trim((string) ($payload['note'] ?? ''));
        $rejectionReason = trim((string) ($payload['rejection_reason'] ?? ''));
        $infoRequest     = trim((string) ($payload['info_request_note'] ?? ''));
        $handlingResult  = trim((string) ($payload['handling_result'] ?? ''));
        $progress        = isset($payload['progress']) ? (int) $payload['progress'] : (int) $complaint['progress'];
        $progress        = max(0, min(100, $progress));

        if ($newStatus === 'Ditolak' && $rejectionReason === '') {
            return ['success' => false, 'message' => 'Alasan penolakan wajib diisi ketika menolak pengaduan.'];
        }
        if ($newStatus === 'Perlu Informasi Tambahan' && $infoRequest === '') {
            return ['success' => false, 'message' => 'Catatan informasi yang diminta wajib diisi.'];
        }

        if ($newStatus === 'Selesai') {
            $progress = 100;
            if ($handlingResult === '') {
                $handlingResult = $note !== '' ? $note : (string) ($complaint['handling_result'] ?? 'Pengaduan telah selesai ditangani.');
            }
        } elseif ($newStatus === 'Ditolak') {
            $progress = 0;
        } elseif ($newStatus === 'Diproses' && $progress === 0) {
            $progress = 20;
        }

        $historyNote = $note;
        if ($newStatus === 'Ditolak') {
            $historyNote = $rejectionReason;
        } elseif ($newStatus === 'Perlu Informasi Tambahan') {
            $historyNote = $infoRequest;
        } elseif ($historyNote === '') {
            $historyNote = "Status diubah menjadi {$newStatus} (Progres {$progress}%).";
        }

        try {
            $this->db->beginTransaction();

            $resolvedAt = ($newStatus === 'Selesai') ? date('Y-m-d H:i:s') : $complaint['resolved_at'];

            $this->execute(
                'UPDATE complaints
                 SET status = :status,
                     progress = :progress,
                     rejection_reason = :rej,
                     info_request_note = :info_note,
                     handling_result = :result,
                     resolved_at = :resolved_at
                 WHERE id = :id',
                [
                    ':status'      => $newStatus,
                    ':progress'    => $progress,
                    ':rej'         => $newStatus === 'Ditolak' ? $rejectionReason : $complaint['rejection_reason'],
                    ':info_note'   => $newStatus === 'Perlu Informasi Tambahan' ? $infoRequest : $complaint['info_request_note'],
                    ':result'      => $handlingResult !== '' ? $handlingResult : $complaint['handling_result'],
                    ':resolved_at' => $resolvedAt,
                    ':id'          => $complaintId,
                ]
            );

            $this->execute(
                'INSERT INTO complaint_status_history (complaint_id, changed_by, old_status, new_status, progress_value, note)
                 VALUES (:cid, :uid, :old_st, :new_st, :prog, :note)',
                [
                    ':cid'    => $complaintId,
                    ':uid'    => $adminId,
                    ':old_st' => $oldStatus,
                    ':new_st' => $newStatus,
                    ':prog'   => $progress,
                    ':note'   => $historyNote,
                ]
            );

            // Buat notifikasi otomatis untuk mahasiswa
            $notif = new Notification($this->db);
            $ticket = $complaint['ticket_number'];
            $studentId = (int) $complaint['user_id'];

            if ($newStatus === 'Diproses' && $oldStatus !== 'Diproses') {
                $notif->create($studentId, $complaintId, 'Pengaduan Diterima & Diproses', "Pengaduan {$ticket} telah diverifikasi dan sedang diproses ({$progress}%).", 'info');
            } elseif ($newStatus === 'Diproses' && $oldStatus === 'Diproses') {
                $notif->create($studentId, $complaintId, "Progres Diperbarui ({$progress}%)", "Progres penanganan pengaduan {$ticket} diperbarui menjadi {$progress}%. {$historyNote}", 'info');
            } elseif ($newStatus === 'Perlu Informasi Tambahan') {
                $notif->create($studentId, $complaintId, 'Perlu Informasi Tambahan', "Petugas meminta informasi tambahan untuk pengaduan {$ticket}: {$infoRequest}", 'warning');
            } elseif ($newStatus === 'Selesai') {
                $notif->create($studentId, $complaintId, 'Pengaduan Selesai', "Pengaduan {$ticket} telah selesai ditangani. Silakan cek bukti penyelesaian dan berikan rating.", 'success');
            } elseif ($newStatus === 'Ditolak') {
                $notif->create($studentId, $complaintId, 'Pengaduan Ditolak', "Pengaduan {$ticket} ditolak. Alasan: {$rejectionReason}", 'danger');
            }

            $this->db->commit();
            return ['success' => true, 'message' => "Status pengaduan berhasil diperbarui menjadi {$newStatus}."];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[CampusCare Update Status Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal memperbarui status pengaduan.'];
        }
    }

    /**
     * Menugaskan atau mengganti teknisi pada sebuah pengaduan.
     */
    public function assignTechnician(int $complaintId, int $technicianId, int $adminId, string $notes = ''): array
    {
        $complaint = $this->findById($complaintId);
        if (!$complaint) {
            return ['success' => false, 'message' => 'Pengaduan tidak ditemukan.'];
        }
        if (in_array($complaint['status'], ['Selesai', 'Ditolak'], true)) {
            return ['success' => false, 'message' => 'Tidak dapat menugaskan teknisi pada pengaduan yang sudah selesai atau ditolak.'];
        }

        $tech = $this->fetchOne('SELECT id, name, unit FROM technicians WHERE id = :id AND is_active = 1 LIMIT 1', [':id' => $technicianId]);
        if (!$tech) {
            return ['success' => false, 'message' => 'Teknisi tidak ditemukan atau sedang nonaktif.'];
        }

        $notes = trim($notes);
        try {
            $this->db->beginTransaction();

            // Nonaktifkan penugasan lama jika ada
            $this->execute(
                'UPDATE complaint_assignments SET is_current = 0, unassigned_at = NOW() WHERE complaint_id = :cid AND is_current = 1',
                [':cid' => $complaintId]
            );

            $this->execute(
                'INSERT INTO complaint_assignments (complaint_id, technician_id, assigned_by, notes, is_current)
                 VALUES (:cid, :tid, :aid, :notes, 1)',
                [
                    ':cid'   => $complaintId,
                    ':tid'   => $technicianId,
                    ':aid'   => $adminId,
                    ':notes' => $notes !== '' ? $notes : null,
                ]
            );

            $oldStatus = (string) $complaint['status'];
            $newStatus = $oldStatus;
            $progress = (int) $complaint['progress'];

            // Otomatis ubah status menjadi Diproses bila masih menunggu verifikasi / info tambahan
            if (in_array($oldStatus, ['Menunggu Verifikasi', 'Perlu Informasi Tambahan'], true)) {
                $newStatus = 'Diproses';
                $progress = max(20, $progress);
                $this->execute(
                    'UPDATE complaints SET status = "Diproses", progress = :prog WHERE id = :id',
                    [':prog' => $progress, ':id' => $complaintId]
                );
            }

            $historyNote = "Teknisi {$tech['name']} ({$tech['unit']}) ditugaskan." . ($notes !== '' ? " Catatan: {$notes}" : '');
            $this->execute(
                'INSERT INTO complaint_status_history (complaint_id, changed_by, old_status, new_status, progress_value, note)
                 VALUES (:cid, :uid, :old_st, :new_st, :prog, :note)',
                [
                    ':cid'    => $complaintId,
                    ':uid'    => $adminId,
                    ':old_st' => $oldStatus,
                    ':new_st' => $newStatus,
                    ':prog'   => $progress,
                    ':note'   => $historyNote,
                ]
            );

            $notif = new Notification($this->db);
            $notif->create(
                (int) $complaint['user_id'],
                $complaintId,
                'Teknisi Ditugaskan',
                "Pengaduan {$complaint['ticket_number']} ditangani oleh {$tech['name']} ({$tech['unit']}).",
                'info'
            );

            $this->db->commit();
            return ['success' => true, 'message' => "Teknisi {$tech['name']} berhasil ditugaskan."];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[CampusCare Assign Technician Error] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menugaskan teknisi.'];
        }
    }

    /**
     * Unggah foto bukti penanganan (sebelum / sesudah / tambahan).
     */
    public function addEvidence(int $complaintId, int $userId, array $file, string $type, string $caption = ''): array
    {
        $allowedTypes = ['awal', 'sebelum', 'sesudah', 'tambahan'];
        if (!in_array($type, $allowedTypes, true)) {
            return ['success' => false, 'message' => 'Tipe bukti tidak valid.'];
        }

        $uploader = new Uploader();
        $res = $uploader->uploadImage($file, 'evidence');
        if (!$res['success']) {
            return ['success' => false, 'message' => $res['error'] ?? 'Gagal mengunggah bukti.'];
        }

        $this->execute(
            'INSERT INTO complaint_evidence (complaint_id, uploaded_by, evidence_type, file_path, original_name, file_size, mime_type, caption)
             VALUES (:cid, :uid, :type, :path, :orig, :size, :mime, :caption)',
            [
                ':cid'     => $complaintId,
                ':uid'     => $userId,
                ':type'    => $type,
                ':path'    => $res['path'],
                ':orig'    => $res['original_name'],
                ':size'    => $res['size'],
                ':mime'    => $res['mime'],
                ':caption' => trim($caption) !== '' ? trim($caption) : null,
            ]
        );

        return ['success' => true, 'message' => 'Foto bukti berhasil diunggah.'];
    }

    /**
     * Kirim pesan diskusi antara mahasiswa dan petugas.
     */
    public function addMessage(int $complaintId, int $senderId, string $senderRole, string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            return ['success' => false, 'message' => 'Isi pesan tidak boleh kosong.'];
        }
        if (mb_strlen($message) > 2000) {
            return ['success' => false, 'message' => 'Pesan maksimal 2000 karakter.'];
        }

        $complaint = $this->findById($complaintId);
        if (!$complaint) {
            return ['success' => false, 'message' => 'Pengaduan tidak ditemukan.'];
        }
        if ($senderRole !== 'admin' && (int) $complaint['user_id'] !== $senderId) {
            return ['success' => false, 'message' => 'Anda tidak memiliki akses mengirim pesan pada pengaduan ini.'];
        }

        $this->execute(
            'INSERT INTO messages (complaint_id, sender_id, message, is_internal) VALUES (:cid, :uid, :msg, 0)',
            [':cid' => $complaintId, ':uid' => $senderId, ':msg' => $message]
        );

        // Bila mahasiswa membalas saat status "Perlu Informasi Tambahan", kirim notif ke admin
        $notif = new Notification($this->db);
        if ($senderRole === 'admin') {
            $notif->create(
                (int) $complaint['user_id'],
                $complaintId,
                'Pesan Baru dari Petugas',
                "Petugas membalas diskusi pada pengaduan {$complaint['ticket_number']}.",
                'info'
            );
        } else {
            $notif->notifyAdmins(
                $complaintId,
                'Tanggapan Baru dari Mahasiswa',
                "Mahasiswa mengirim pesan baru pada pengaduan {$complaint['ticket_number']}.",
                'info'
            );
        }

        return ['success' => true, 'message' => 'Pesan berhasil dikirim.'];
    }

    /**
     * Statistik KPI untuk dashboard mahasiswa atau admin.
     */
    public function getStats(?int $userId = null): array
    {
        $where = $userId !== null ? 'WHERE user_id = :uid' : '';
        $params = $userId !== null ? [':uid' => $userId] : [];

        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN status = 'Perlu Informasi Tambahan' THEN 1 ELSE 0 END) AS perlu_info,
                SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS ditolak
             FROM complaints {$where}",
            $params
        );

        return [
            'total'      => (int) ($row['total'] ?? 0),
            'menunggu'   => (int) ($row['menunggu'] ?? 0),
            'perlu_info' => (int) ($row['perlu_info'] ?? 0),
            'diproses'   => (int) ($row['diproses'] ?? 0),
            'selesai'    => (int) ($row['selesai'] ?? 0),
            'ditolak'    => (int) ($row['ditolak'] ?? 0),
        ];
    }

    /**
     * Statistik pengaduan per kategori (untuk grafik & ringkasan Admin).
     */
    public function getStatsByCategory(): array
    {
        return $this->fetchAll(
            'SELECT cat.id, cat.name, cat.icon, COUNT(c.id) AS total
             FROM categories cat
             LEFT JOIN complaints c ON c.category_id = cat.id
             GROUP BY cat.id, cat.name, cat.icon
             ORDER BY total DESC, cat.name ASC'
        );
    }

    /**
     * Statistik pengaduan per bulan (6 bulan terakhir untuk grafik tren Admin).
     */
    public function getMonthlyTrend(int $months = 6): array
    {
        $rows = $this->fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
             FROM complaints
             WHERE created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL :m MONTH)
             GROUP BY ym
             ORDER BY ym ASC",
            [':m' => max(1, $months - 1)]
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r['ym']] = (int) $r['total'];
        }

        $result = [];
        $bulanIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . " -{$i} months");
            $ym = date('Y-m', $ts);
            $label = $bulanIndo[(int) date('n', $ts)] . ' ' . date('Y', $ts);
            $result[] = [
                'ym'    => $ym,
                'label' => $label,
                'total' => $map[$ym] ?? 0,
            ];
        }
        return $result;
    }

    /**
     * Pengaduan yang membutuhkan tindakan segera oleh admin.
     */
    public function getNeedsAction(int $limit = 6): array
    {
        $sql = "SELECT c.id, c.ticket_number, c.title, c.status, c.room, c.floor, c.is_anonymous, c.created_at,
                       b.code AS building_code, cat.name AS category_name, u.name AS reporter_name
                FROM complaints c
                INNER JOIN buildings b ON b.id = c.building_id
                INNER JOIN categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.user_id
                WHERE c.status IN ('Menunggu Verifikasi', 'Perlu Informasi Tambahan')
                ORDER BY FIELD(c.status, 'Menunggu Verifikasi', 'Perlu Informasi Tambahan'), c.created_at ASC
                LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
