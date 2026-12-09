<?php
/**
 * WAGTW - Backup Chat Model
 * Handles chat statistics, media size calculations, and chunked export queries
 * scoped to Super Admin and Admin roles.
 */

class Backup_model {
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /**
     * Ambil daftar device beserta statistik jumlah chat, kontak, dan media
     */
    public function getDevicesWithChatStats($userId)
    {
        $this->db->query("SELECT d.id, d.user_id, d.name, d.phone, d.session_id, d.status,
                                 u.name AS owner_name, u.username AS owner_username,
                                 COUNT(m.id) AS total_messages,
                                 COUNT(DISTINCT CASE
                                     WHEN m.id IS NULL THEN NULL
                                     WHEN m.direction = 'in' THEN m.from_phone
                                     ELSE m.to_phone
                                 END) AS total_contacts,
                                 SUM(CASE WHEN m.media_path IS NOT NULL AND m.media_path != '' THEN 1 ELSE 0 END) AS total_media_msgs,
                                 MAX(m.created_at) AS last_message_at
                          FROM devices d
                          LEFT JOIN users u ON u.id = d.user_id
                          LEFT JOIN messages m ON m.device_id = d.id AND m.user_id IN ($userId)
                          WHERE d.user_id IN ($userId)
                          GROUP BY d.id, d.user_id, d.name, d.phone, d.session_id, d.status, u.name, u.username
                          ORDER BY d.id ASC");
        $devices = $this->db->resultSet() ?: [];

        // Hitung ukuran file media fisik per device
        $this->db->query("SELECT DISTINCT device_id, media_path
                          FROM messages
                          WHERE user_id IN ($userId)
                            AND media_path IS NOT NULL
                            AND media_path != ''");
        $mediaRows = $this->db->resultSet() ?: [];

        $mediaStatsByDevice = [];
        foreach ($mediaRows as $r) {
            $devId = intval($r['device_id']);
            $abs = $this->resolveSafeMediaFilePath($r['media_path']);
            if ($abs !== null) {
                if (!isset($mediaStatsByDevice[$devId])) {
                    $mediaStatsByDevice[$devId] = ['files' => 0, 'bytes' => 0];
                }
                $mediaStatsByDevice[$devId]['files']++;
                $mediaStatsByDevice[$devId]['bytes'] += (@filesize($abs) ?: 0);
            }
        }

        foreach ($devices as &$d) {
            $id = intval($d['id']);
            $mFiles = $mediaStatsByDevice[$id]['files'] ?? 0;
            $mBytes = $mediaStatsByDevice[$id]['bytes'] ?? 0;
            $d['total_messages']       = intval($d['total_messages'] ?? 0);
            $d['total_contacts']       = intval($d['total_contacts'] ?? 0);
            $d['total_media_files']    = $mFiles;
            $d['media_bytes']          = $mBytes;
            $d['media_size_formatted'] = self::formatBytes($mBytes);
        }
        unset($d);

        return $devices;
    }

    /**
     * Validasi & ambil 1 device milik user scope
     */
    public function getDeviceById($deviceId, $userId)
    {
        $this->db->query("SELECT d.*, u.name AS owner_name, u.username AS owner_username
                          FROM devices d
                          LEFT JOIN users u ON u.id = d.user_id
                          WHERE d.id = :id AND d.user_id IN ($userId)
                          LIMIT 1");
        $this->db->bind('id', intval($deviceId));
        return $this->db->single();
    }

    /**
     * Hitung ringkasan pesan, kontak, dan ukuran media sesuai filter
     */
    public function getSummaryStats($userId, $filters = [])
    {
        [$whereSql, $params] = $this->buildFilterWhere($userId, $filters);

        $this->db->query("SELECT COUNT(*) AS total_messages,
                                 COUNT(DISTINCT CONCAT(m.device_id, '|', CASE WHEN m.direction = 'in' THEN m.from_phone ELSE m.to_phone END)) AS total_contacts,
                                 COUNT(DISTINCT m.device_id) AS total_devices
                          FROM messages m
                          WHERE {$whereSql}");
        $this->bindParams($params);
        $agg = $this->db->single() ?: [];

        $this->db->query("SELECT DISTINCT m.media_path
                          FROM messages m
                          WHERE {$whereSql}
                            AND m.media_path IS NOT NULL
                            AND m.media_path != ''");
        $this->bindParams($params);
        $mediaRows = $this->db->resultSet() ?: [];

        $mediaFiles = 0;
        $mediaBytes = 0;
        foreach ($mediaRows as $r) {
            $abs = $this->resolveSafeMediaFilePath($r['media_path']);
            if ($abs !== null) {
                $mediaFiles++;
                $mediaBytes += (@filesize($abs) ?: 0);
            }
        }

        return [
            'total_messages'       => intval($agg['total_messages'] ?? 0),
            'total_contacts'       => intval($agg['total_contacts'] ?? 0),
            'total_devices'        => intval($agg['total_devices'] ?? 0),
            'total_media_files'    => $mediaFiles,
            'media_bytes'          => $mediaBytes,
            'media_size_formatted' => self::formatBytes($mediaBytes),
        ];
    }

    /**
     * Ambil daftar percakapan unik sesuai filter untuk pengelompokan backup HTML / ringkasan
     */
    public function getConversationGroups($userId, $filters = [])
    {
        [$whereSql, $params] = $this->buildFilterWhere($userId, $filters);

        $this->db->query("SELECT m.device_id,
                                 COALESCE(d.name, CONCAT('Device #', m.device_id)) AS device_name,
                                 COALESCE(d.phone, '') AS device_phone,
                                 CASE WHEN m.direction = 'in' THEN m.from_phone ELSE m.to_phone END AS contact_phone,
                                 COUNT(*) AS msg_count,
                                 MIN(m.created_at) AS first_at,
                                 MAX(m.created_at) AS last_at
                          FROM messages m
                          LEFT JOIN devices d ON d.id = m.device_id
                          WHERE {$whereSql}
                          GROUP BY m.device_id, d.name, d.phone, contact_phone
                          ORDER BY MAX(m.id) DESC");
        $this->bindParams($params);
        return $this->db->resultSet() ?: [];
    }

    /**
     * Ambil pesan per potongan (cursor pagination) untuk menjaga pemakaian RAM tetap rendah
     */
    public function fetchMessagesChunk($userId, $filters = [], $lastId = 0, $limit = 1000)
    {
        [$whereSql, $params] = $this->buildFilterWhere($userId, $filters);
        $limit = max(1, min(5000, intval($limit)));

        $this->db->query("SELECT m.id, m.device_id, m.user_id, m.wa_msg_id,
                                 COALESCE(d.name, CONCAT('Device #', m.device_id)) AS device_name,
                                 COALESCE(d.phone, '') AS device_phone,
                                 m.from_phone, m.to_phone,
                                 CASE WHEN m.direction = 'in' THEN m.from_phone ELSE m.to_phone END AS contact_phone,
                                 m.msg_type, m.message, m.media_path, m.direction, m.status, m.created_at
                          FROM messages m
                          LEFT JOIN devices d ON d.id = m.device_id
                          WHERE {$whereSql} AND m.id > :last_id
                          ORDER BY m.id ASC
                          LIMIT {$limit}");
        $this->bindParams($params);
        $this->db->bind('last_id', intval($lastId));
        return $this->db->resultSet() ?: [];
    }

    /**
     * Ambil pesan dalam 1 percakapan spesifik per potongan (untuk viewer HTML terkelompok)
     */
    public function fetchConversationMessagesChunk($userId, $deviceId, $contactPhone, $filters = [], $lastId = 0, $limit = 1000)
    {
        $filters['device_id'] = intval($deviceId);
        [$whereSql, $params] = $this->buildFilterWhere($userId, $filters);
        $limit = max(1, min(5000, intval($limit)));

        $this->db->query("SELECT m.id, m.device_id, m.wa_msg_id, m.from_phone, m.to_phone,
                                 m.msg_type, m.message, m.media_path, m.direction, m.status, m.created_at
                          FROM messages m
                          WHERE {$whereSql}
                            AND ((m.direction = 'in' AND m.from_phone = :contact_in)
                              OR (m.direction = 'out' AND m.to_phone = :contact_out))
                            AND m.id > :last_id
                          ORDER BY m.id ASC
                          LIMIT {$limit}");
        $this->bindParams($params);
        $this->db->bind('contact_in', $contactPhone);
        $this->db->bind('contact_out', $contactPhone);
        $this->db->bind('last_id', intval($lastId));
        return $this->db->resultSet() ?: [];
    }

    /**
     * Resolve path media secara aman agar hanya membaca file yang benar-benar ada di public/uploads/
     */
    public function resolveSafeMediaFilePath($mediaPath)
    {
        $raw = trim((string)$mediaPath);
        if ($raw === '') return null;

        $rel = ltrim(str_replace('\\', '/', $raw), '/');
        if (strpos($rel, 'uploads/') !== 0) {
            return null;
        }

        $uploadsRoot = realpath(dirname(__DIR__, 2) . '/public/uploads');
        if ($uploadsRoot === false) return null;

        $abs  = dirname(__DIR__, 2) . '/public/' . $rel;
        $real = realpath($abs);
        if ($real === false || strpos($real, $uploadsRoot) !== 0 || !is_file($real)) {
            return null;
        }
        return $real;
    }

    private function buildFilterWhere($userId, $filters)
    {
        $where  = ["m.user_id IN ($userId)"];
        $params = [];

        $deviceId = intval($filters['device_id'] ?? 0);
        if ($deviceId > 0) {
            $where[] = "m.device_id = :device_id";
            $params['device_id'] = $deviceId;
        }

        $startDate = trim((string)($filters['start_date'] ?? ''));
        if ($startDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $where[] = "m.created_at >= :start_dt";
            $params['start_dt'] = $startDate . ' 00:00:00';
        }

        $endDate = trim((string)($filters['end_date'] ?? ''));
        if ($endDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $where[] = "m.created_at <= :end_dt";
            $params['end_dt'] = $endDate . ' 23:59:59';
        }

        $direction = trim((string)($filters['direction'] ?? 'all'));
        if ($direction === 'in' || $direction === 'out') {
            $where[] = "m.direction = :direction";
            $params['direction'] = $direction;
        }

        return [implode(' AND ', $where), $params];
    }

    private function bindParams($params)
    {
        foreach ($params as $key => $val) {
            $this->db->bind($key, $val);
        }
    }

    public static function formatBytes($bytes)
    {
        $bytes = floatval($bytes);
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $idx   = 0;
        while ($bytes >= 1024 && $idx < count($units) - 1) {
            $bytes /= 1024;
            $idx++;
        }
        return round($bytes, $idx > 0 ? 2 : 0) . ' ' . $units[$idx];
    }
}
