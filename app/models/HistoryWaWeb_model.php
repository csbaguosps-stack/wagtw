<?php
/**
 * WAGTW - History WA Web Model
 * Handles conversation aggregation, message histories, and status updates.
 */

class HistoryWaWeb_model {
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /**
     * Ambil semua device WhatsApp milik user
     */
    public function getDevices($userId)
    {
        $this->db->query("SELECT id, name, phone, session_id, status FROM devices WHERE user_id IN ($userId) ORDER BY id ASC");
        return $this->db->resultSet();
    }

    /**
     * Ambil detail 1 device
     */
    public function getDeviceById($deviceId, $userId)
    {
        $this->db->query("SELECT * FROM devices WHERE id = :id AND user_id IN ($userId) LIMIT 1");
        $this->db->bind('id', $deviceId);
        return $this->db->single();
    }

    /**
     * Ambil daftar percakapan (distinct kontak) beserta pesan terakhirnya, diurutkan dari aktivitas terbaru
     */
    public function getConversations($userId, $deviceId = 0, $search = '')
    {
        $sql = "SELECT 
                    sub.device_id,
                    sub.contact_phone,
                    sub.last_activity,
                    sub.unread_count,
                    sub.total_messages,
                    m.id AS last_msg_id,
                    m.message AS last_message,
                    m.media_path AS last_media_path,
                    m.direction AS last_direction,
                    m.status AS last_status,
                    m.msg_type AS last_msg_type,
                    m.created_at AS last_created_at,
                    d.name AS device_name,
                    d.phone AS device_phone,
                    d.session_id,
                    d.status AS device_status
                FROM (
                    SELECT 
                        device_id,
                        CASE WHEN direction = 'in' THEN from_phone ELSE to_phone END AS contact_phone,
                        MAX(id) AS latest_msg_id,
                        MAX(created_at) AS last_activity,
                        SUM(CASE WHEN direction = 'in' AND status != 'read' THEN 1 ELSE 0 END) AS unread_count,
                        COUNT(id) AS total_messages
                    FROM messages
                    WHERE user_id IN ($userId) AND is_deleted = 0";

        if ($deviceId > 0) {
            $sql .= " AND device_id = :device_id";
        }

        if (!empty($search)) {
            $sql .= " AND (from_phone LIKE :search OR to_phone LIKE :search OR message LIKE :search)";
        }

        $sql .= " GROUP BY device_id, CASE WHEN direction = 'in' THEN from_phone ELSE to_phone END
                ) sub
                JOIN messages m ON m.id = sub.latest_msg_id
                LEFT JOIN devices d ON d.id = sub.device_id
                ORDER BY sub.last_activity DESC, sub.latest_msg_id DESC, sub.device_id ASC, sub.contact_phone ASC
                LIMIT 150";

        $this->db->query($sql);
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        if (!empty($search)) {
            $this->db->bind('search', '%' . $search . '%');
        }

        return $this->db->resultSet();
    }

    /**
     * Ambil histori pesan lengkap antara device dan suatu kontak
     */
    public function getMessages($userId, $deviceId, $contactPhone, $limit = 200, $afterId = 0)
    {
        $limitInt = intval($limit) > 0 ? intval($limit) : 200;
        $cleanPhone = preg_replace('/[^0-9]/', '', $contactPhone);

        $sql = "SELECT 
                    m.*,
                    d.name AS device_name,
                    d.phone AS device_phone
                FROM messages m
                LEFT JOIN devices d ON d.id = m.device_id
                WHERE m.user_id IN ($userId)
                  AND m.is_deleted = 0";

        if ($deviceId > 0) {
            $sql .= " AND m.device_id = :device_id";
        }

        $sql .= " AND (
                      (m.direction = 'in' AND (m.from_phone = :contact_in OR REPLACE(m.from_phone, '+', '') = :clean_in))
                      OR
                      (m.direction = 'out' AND (m.to_phone = :contact_out OR REPLACE(m.to_phone, '+', '') = :clean_out))
                  )";

        if ($afterId > 0) {
            $sql .= " AND m.id > :after_id ORDER BY m.created_at ASC, m.id ASC";
        } else {
            $sql .= " ORDER BY m.created_at DESC, m.id DESC LIMIT {$limitInt}";
        }

        $this->db->query($sql);
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        $this->db->bind('contact_in', $contactPhone);
        $this->db->bind('clean_in', $cleanPhone);
        $this->db->bind('contact_out', $contactPhone);
        $this->db->bind('clean_out', $cleanPhone);

        if ($afterId > 0) {
            $this->db->bind('after_id', $afterId);
        }

        $results = $this->db->resultSet();
        if ($afterId === 0) {
            $results = array_reverse($results);
        }
        return $results;
    }

    /**
     * Tandai pesan masuk dari kontak ini sebagai terbaca
     */
    public function markAsRead($userId, $deviceId, $contactPhone)
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $contactPhone);
        $sql = "UPDATE messages 
                SET status = 'read' 
                WHERE user_id IN ($userId) 
                  AND direction = 'in' 
                  AND (from_phone = :contact OR REPLACE(from_phone, '+', '') = :clean)
                  AND status != 'read'";
        if ($deviceId > 0) {
            $sql .= " AND device_id = :device_id";
        }
        $this->db->query($sql);
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        $this->db->bind('contact', $contactPhone);
        $this->db->bind('clean', $cleanPhone);
        $this->db->execute();
        return $this->db->rowCount();
    }

    /**
     * Tandai SEMUA pesan masuk sebagai telah dibaca
     */
    public function markAllAsRead($userId, $deviceId = 0)
    {
        $sql = "UPDATE messages 
                SET status = 'read' 
                WHERE user_id IN ($userId) 
                  AND direction = 'in' 
                  AND status != 'read'";
        if ($deviceId > 0) {
            $sql .= " AND device_id = :device_id";
        }
        $this->db->query($sql);
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        $this->db->execute();
        return $this->db->rowCount();
    }

    /**
     * Hapus file fisik di folder public/uploads/waweb/ yang sudah tidak direferensikan oleh pesan manapun.
     * File di folder uploads/broadcasts/ tetap dilindungi agar campaign broadcast lain tidak terganggu.
     */
    public static function cleanupOrphanedMediaFiles($db, array $mediaPaths)
    {
        $uniquePaths = array_values(array_unique(array_filter(array_map('trim', $mediaPaths))));
        if (empty($uniquePaths)) return 0;

        $wawebBaseDir = realpath(dirname(__DIR__, 2) . '/public/uploads/waweb');
        if ($wawebBaseDir === false || !is_dir($wawebBaseDir)) return 0;

        $deletedCount = 0;
        foreach ($uniquePaths as $rawPath) {
            $rel = ltrim(str_replace('\\', '/', $rawPath), '/');
            // Hanya hapus file milik History WA Web (uploads/waweb/...)
            if (strpos($rel, 'uploads/waweb/') !== 0) {
                continue;
            }

            // Pastikan tidak ada baris pesan lain yang masih memakai file ini
            $db->query("SELECT COUNT(*) AS cnt FROM messages WHERE media_path = :mp");
            $db->bind('mp', $rawPath);
            $row = $db->single();
            if ($row && intval($row['cnt']) > 0) {
                continue;
            }

            $absTarget = dirname(__DIR__, 2) . '/public/' . $rel;
            $realTarget = realpath($absTarget);
            if ($realTarget !== false && strpos($realTarget, $wawebBaseDir) === 0 && is_file($realTarget)) {
                if (@unlink($realTarget)) {
                    $deletedCount++;
                    // Hapus folder bulan jika kosong
                    $parentDir = dirname($realTarget);
                    if ($parentDir !== $wawebBaseDir && is_dir($parentDir)) {
                        $remaining = @scandir($parentDir);
                        if (is_array($remaining) && count($remaining) <= 2) {
                            @rmdir($parentDir);
                        }
                    }
                }
            }
        }
        return $deletedCount;
    }

    /**
     * Hapus seluruh percakapan dengan kontak tertentu (beserta file media terkait)
     */
    public function deleteConversation($userId, $deviceId, $contactPhone)
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $contactPhone);
        $whereSql = "user_id IN ($userId)";
        if ($deviceId > 0) {
            $whereSql .= " AND device_id = :device_id";
        }
        $whereSql .= " AND (
                          (direction = 'in' AND (from_phone = :contact_in OR REPLACE(from_phone, '+', '') = :clean_in))
                          OR
                          (direction = 'out' AND (to_phone = :contact_out OR REPLACE(to_phone, '+', '') = :clean_out))
                      )";

        // 1. Kumpulkan semua media_path sebelum baris dihapus
        $this->db->query("SELECT DISTINCT media_path FROM messages WHERE {$whereSql} AND media_path IS NOT NULL AND media_path != ''");
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        $this->db->bind('contact_in', $contactPhone);
        $this->db->bind('clean_in', $cleanPhone);
        $this->db->bind('contact_out', $contactPhone);
        $this->db->bind('clean_out', $cleanPhone);
        $mediaRows = $this->db->resultSet();
        $mediaPaths = array_column($mediaRows ?: [], 'media_path');

        // 2. Hapus pesan dari database
        $this->db->query("DELETE FROM messages WHERE {$whereSql}");
        if ($deviceId > 0) {
            $this->db->bind('device_id', $deviceId);
        }
        $this->db->bind('contact_in', $contactPhone);
        $this->db->bind('clean_in', $cleanPhone);
        $this->db->bind('contact_out', $contactPhone);
        $this->db->bind('clean_out', $cleanPhone);
        $this->db->execute();
        $rowCount = $this->db->rowCount();

        // 3. Hapus file fisik yang sudah tidak terpakai
        if ($rowCount > 0 && !empty($mediaPaths)) {
            self::cleanupOrphanedMediaFiles($this->db, $mediaPaths);
        }

        return $rowCount;
    }

    /**
     * Hapus satu pesan spesifik (beserta file media terkait jika ada)
     */
    public function deleteMessage($id, $userId)
    {
        $this->db->query("SELECT media_path FROM messages WHERE id = :id AND user_id IN ($userId) LIMIT 1");
        $this->db->bind('id', $id);
        $existing = $this->db->single();

        $this->db->query("DELETE FROM messages WHERE id = :id AND user_id IN ($userId)");
        $this->db->bind('id', $id);
        $this->db->execute();
        $rowCount = $this->db->rowCount();

        if ($rowCount > 0 && !empty($existing['media_path'])) {
            self::cleanupOrphanedMediaFiles($this->db, [$existing['media_path']]);
        }

        return $rowCount;
    }

    /**
     * Ambil status AI terkini untuk kontak tertentu pada device tertentu
     * Mengacu pada pengaturan device_ai_settings (/public/aitemplate) & tabel ai_muted_contacts
     */
    public function getContactAiStatus($deviceId, $contactPhone)
    {
        $deviceId = intval($deviceId);
        $rawPhone = trim((string)$contactPhone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);

        $defaultStatus = [
            'ai_enabled'          => false,
            'is_muted'            => false,
            'ai_active'           => false,
            'muted_until'         => null,
            'muted_until_display' => null,
            'reason'              => null,
            'reactivate_duration' => 'next_day',
            'reactivate_label'    => 'Besok Pukul 00:00'
        ];

        if ($deviceId <= 0 || empty($rawPhone)) {
            return $defaultStatus;
        }

        $this->db->query("SELECT ai_enabled, ai_reactivate_duration FROM device_ai_settings WHERE device_id = :device_id LIMIT 1");
        $this->db->bind('device_id', $deviceId);
        $setting = $this->db->single();

        $aiEnabled = !empty($setting) && !empty($setting['ai_enabled']) && intval($setting['ai_enabled']) === 1;
        $duration  = !empty($setting['ai_reactivate_duration']) ? $setting['ai_reactivate_duration'] : 'next_day';

        $status = $defaultStatus;
        $status['ai_enabled']          = $aiEnabled;
        $status['reactivate_duration'] = $duration;
        $status['reactivate_label']    = $this->formatDurationLabel($duration);

        $this->db->query("SELECT id, phone, muted_date, muted_until, reason,
                                 CASE WHEN muted_until IS NOT NULL AND muted_until <= NOW() THEN 1 ELSE 0 END AS is_expired,
                                 DATE(muted_date) AS muted_date_only,
                                 CURDATE() AS db_today,
                                 DATE(muted_until) AS muted_until_date
                          FROM ai_muted_contacts
                          WHERE device_id = :device_id
                            AND (phone = :raw_phone OR phone = :clean_phone)
                          ORDER BY id DESC LIMIT 1");
        $this->db->bind('device_id', $deviceId);
        $this->db->bind('raw_phone', $rawPhone);
        $this->db->bind('clean_phone', $cleanPhone ?: $rawPhone);
        $muteRow = $this->db->single();

        $isMuted = false;
        if (!empty($muteRow)) {
            if (!empty($muteRow['muted_until'])) {
                if (intval($muteRow['is_expired']) === 1) {
                    // Masa mute sudah lewat -> bersihkan otomatis
                    $this->db->query("DELETE FROM ai_muted_contacts WHERE id = :id");
                    $this->db->bind('id', intval($muteRow['id']));
                    $this->db->execute();
                } else {
                    $isMuted = true;
                    $status['muted_until'] = $muteRow['muted_until'];
                    $ts = strtotime($muteRow['muted_until']);
                    $sameDay = (!empty($muteRow['muted_until_date']) && $muteRow['muted_until_date'] === $muteRow['db_today']);
                    $status['muted_until_display'] = $ts ? date($sameDay ? 'H:i' : 'd/m H:i', $ts) : $muteRow['muted_until'];
                    $status['reason'] = $muteRow['reason'] ?? 'admin_talking';
                }
            } elseif (($muteRow['reason'] ?? '') === 'manual' || $duration === 'manual') {
                $isMuted = true;
                $status['muted_until_display'] = 'Manual';
                $status['reason'] = 'manual';
            } elseif (!empty($muteRow['muted_date_only']) && $muteRow['muted_date_only'] === $muteRow['db_today']) {
                $isMuted = true;
                $status['muted_until_display'] = 'Besok 00:00';
                $status['reason'] = $muteRow['reason'] ?? 'admin_talking';
            } else {
                // Mute harian kemarin sudah kadaluarsa
                $this->db->query("DELETE FROM ai_muted_contacts WHERE id = :id");
                $this->db->bind('id', intval($muteRow['id']));
                $this->db->execute();
            }
        }

        $status['is_muted']  = $isMuted;
        $status['ai_active'] = ($aiEnabled && !$isMuted);

        return $status;
    }

    /**
     * Format label durasi reaktivasi AI agar mudah dipahami admin
     */
    private function formatDurationLabel($duration)
    {
        $map = [
            '1_minute'   => '1 Menit',
            '5_minutes'  => '5 Menit',
            '15_minutes' => '15 Menit',
            '30_minutes' => '30 Menit',
            '1_hour'     => '1 Jam',
            '2_hours'    => '2 Jam',
            '3_hours'    => '3 Jam',
            '6_hours'    => '6 Jam',
            '12_hours'   => '12 Jam',
            '24_hours'   => '24 Jam',
            'next_day'   => 'Besok Pukul 00:00',
            'manual'     => 'Manual Saja',
        ];
        if (isset($map[$duration])) {
            return $map[$duration];
        }
        if (strpos($duration, 'custom_') === 0) {
            $raw = trim(substr($duration, 7));
            if (substr($raw, -1) === 'm') {
                return intval($raw) . ' Menit';
            }
            if (substr($raw, -1) === 'h') {
                return intval($raw) . ' Jam';
            }
            if (intval($raw) > 0) {
                return intval($raw) . ' Menit';
            }
        }
        return 'Besok Pukul 00:00';
    }
}
