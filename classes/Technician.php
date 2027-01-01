<?php
/**
 * CampusCare - Technician Model
 * Mengelola CRUD teknisi, status aktif, serta daftar tugas masing-masing teknisi.
 */

declare(strict_types=1);

class Technician extends BaseModel
{
    protected string $table = 'technicians';

    public function getAll(bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'WHERE t.is_active = 1' : '';
        return $this->fetchAll(
            "SELECT t.*,
                    SUM(CASE WHEN ca.is_current = 1 AND c.status = 'Diproses' THEN 1 ELSE 0 END) AS active_tasks,
                    SUM(CASE WHEN ca.is_current = 1 AND c.status = 'Selesai' THEN 1 ELSE 0 END) AS completed_tasks,
                    COUNT(DISTINCT CASE WHEN ca.is_current = 1 THEN ca.complaint_id END) AS total_tasks
             FROM technicians t
             LEFT JOIN complaint_assignments ca ON ca.technician_id = t.id
             LEFT JOIN complaints c ON c.id = ca.complaint_id
             {$where}
             GROUP BY t.id
             ORDER BY t.is_active DESC, t.name ASC"
        );
    }

    public function getActiveList(): array
    {
        return $this->fetchAll(
            'SELECT id, name, unit, phone, specialty FROM technicians WHERE is_active = 1 ORDER BY name ASC'
        );
    }

    public function create(array $data): array
    {
        $name      = trim((string) ($data['name'] ?? ''));
        $unit      = trim((string) ($data['unit'] ?? ''));
        $phone     = trim((string) ($data['phone'] ?? ''));
        $email     = trim((string) ($data['email'] ?? ''));
        $specialty = trim((string) ($data['specialty'] ?? ''));

        if ($name === '' || $unit === '' || $phone === '') {
            return ['success' => false, 'message' => 'Nama teknisi, unit kerja, dan nomor telepon wajib diisi.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format email teknisi tidak valid.'];
        }

        $this->execute(
            'INSERT INTO technicians (name, unit, phone, email, specialty, is_active)
             VALUES (:name, :unit, :phone, :email, :specialty, 1)',
            [
                ':name'      => $name,
                ':unit'      => $unit,
                ':phone'     => $phone,
                ':email'     => $email !== '' ? $email : null,
                ':specialty' => $specialty !== '' ? $specialty : null,
            ]
        );

        return ['success' => true, 'id' => (int) $this->db->lastInsertId(), 'message' => 'Data teknisi berhasil ditambahkan.'];
    }

    public function update(int $id, array $data): array
    {
        $name      = trim((string) ($data['name'] ?? ''));
        $unit      = trim((string) ($data['unit'] ?? ''));
        $phone     = trim((string) ($data['phone'] ?? ''));
        $email     = trim((string) ($data['email'] ?? ''));
        $specialty = trim((string) ($data['specialty'] ?? ''));
        $isActive  = isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1;

        if ($name === '' || $unit === '' || $phone === '') {
            return ['success' => false, 'message' => 'Nama teknisi, unit kerja, dan nomor telepon wajib diisi.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format email teknisi tidak valid.'];
        }

        $this->execute(
            'UPDATE technicians
             SET name = :name, unit = :unit, phone = :phone, email = :email, specialty = :specialty, is_active = :active
             WHERE id = :id',
            [
                ':name'      => $name,
                ':unit'      => $unit,
                ':phone'     => $phone,
                ':email'     => $email !== '' ? $email : null,
                ':specialty' => $specialty !== '' ? $specialty : null,
                ':active'    => $isActive,
                ':id'        => $id,
            ]
        );

        return ['success' => true, 'message' => 'Data teknisi berhasil diperbarui.'];
    }

    public function toggleStatus(int $id): array
    {
        $tech = $this->findById($id);
        if (!$tech) {
            return ['success' => false, 'message' => 'Data teknisi tidak ditemukan.'];
        }
        $newStatus = (int) $tech['is_active'] === 1 ? 0 : 1;
        $this->execute(
            'UPDATE technicians SET is_active = :status WHERE id = :id',
            [':status' => $newStatus, ':id' => $id]
        );
        $label = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
        return ['success' => true, 'message' => "Teknisi berhasil {$label}."];
    }

    public function delete(int $id): array
    {
        $assignedCount = (int) $this->fetchScalar(
            'SELECT COUNT(*) FROM complaint_assignments WHERE technician_id = :id',
            [':id' => $id]
        );
        if ($assignedCount > 0) {
            // Nonaktifkan daripada hapus permanen agar riwayat pengaduan tetap utuh
            $this->execute('UPDATE technicians SET is_active = 0 WHERE id = :id', [':id' => $id]);
            return [
                'success' => true,
                'message' => 'Teknisi memiliki riwayat penugasan sehingga dinonaktifkan untuk menjaga integritas data.',
            ];
        }
        $this->execute('DELETE FROM technicians WHERE id = :id', [':id' => $id]);
        return ['success' => true, 'message' => 'Data teknisi berhasil dihapus.'];
    }

    public function getAssignedComplaints(int $technicianId): array
    {
        return $this->fetchAll(
            'SELECT c.id, c.ticket_number, c.title, c.status, c.progress, c.room, c.floor,
                    b.code AS building_code, b.name AS building_name, ca.assigned_at, ca.notes
             FROM complaint_assignments ca
             INNER JOIN complaints c ON c.id = ca.complaint_id
             INNER JOIN buildings b ON b.id = c.building_id
             WHERE ca.technician_id = :tid AND ca.is_current = 1
             ORDER BY c.updated_at DESC',
            [':tid' => $technicianId]
        );
    }
}
