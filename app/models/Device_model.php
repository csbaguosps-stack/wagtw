<?php

class Device_model {
    private $table = 'devices';
    private $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    public function getAllDevicesByUser($userId)
    {
        $this->db->query("SELECT d.*, u.username as creator_username, u.name as creator_name,
                                 das.ai_enabled
                          FROM " . $this->table . " d 
                          LEFT JOIN users u ON u.id = d.user_id 
                          LEFT JOIN device_ai_settings das ON das.device_id = d.id
                          WHERE d.user_id IN ($userId) 
                          ORDER BY d.id DESC");
        return $this->db->resultSet();
    }

    public function getDeviceById($id, $userId)
    {
        $this->db->query("SELECT * FROM " . $this->table . " WHERE id = :id AND user_id IN ($userId) LIMIT 1");
        $this->db->bind('id',      $id);
        return $this->db->single();
    }

    public function getDeviceBySession($sessionId)
    {
        $this->db->query("SELECT * FROM " . $this->table . " WHERE session_id = :session_id LIMIT 1");
        $this->db->bind('session_id', $sessionId);
        return $this->db->single();
    }

    public function addDevice($data)
    {
        $query = "INSERT INTO " . $this->table . " (user_id, name, session_id, phone, status, created_at)
                  VALUES (:user_id, :name, :session_id, :phone, :status, NOW())";
        $this->db->query($query);
        $this->db->bind('user_id',    $data['user_id']);
        $this->db->bind('name',       $data['name']);
        $this->db->bind('session_id', $data['session_id']);
        $this->db->bind('phone',      $data['phone']  ?? null);
        $this->db->bind('status',     $data['status'] ?? 'pending');

        $this->db->execute();
        return $this->db->rowCount();
    }

    public function updateStatus($sessionId, $status, $phone = null)
    {
        if ($phone !== null) {
            $this->db->query("UPDATE " . $this->table . " SET status = :status, phone = :phone WHERE session_id = :session_id");
            $this->db->bind('phone', $phone);
        } else {
            $this->db->query("UPDATE " . $this->table . " SET status = :status WHERE session_id = :session_id");
        }
        $this->db->bind('status',     $status);
        $this->db->bind('session_id', $sessionId);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function deleteDevice($id, $userId)
    {
        $this->db->query("SELECT DISTINCT media_path FROM messages WHERE device_id = :id AND user_id IN ($userId) AND media_path IS NOT NULL AND media_path != ''");
        $this->db->bind('id', $id);
        $mediaRows = $this->db->resultSet();
        $mediaPaths = array_column($mediaRows ?: [], 'media_path');

        $this->db->query("DELETE FROM " . $this->table . " WHERE id = :id AND user_id IN ($userId)");
        $this->db->bind('id',      $id);
        $this->db->execute();
        $rowCount = $this->db->rowCount();

        if ($rowCount > 0 && !empty($mediaPaths)) {
            require_once __DIR__ . '/HistoryWaWeb_model.php';
            HistoryWaWeb_model::cleanupOrphanedMediaFiles($this->db, $mediaPaths);
        }

        return $rowCount;
    }

    /**
     * Format byte ke ukuran yang mudah dibaca (B, KB, MB, GB)
     */
    public static function formatBytes($bytes)
    {
        $bytes = max(0, (int)$bytes);
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        if ($bytes < 1073741824) return round($bytes / 1048576, 2) . ' MB';
        return round($bytes / 1073741824, 2) . ' GB';
    }

    /**
     * Hitung penggunaan kapasitas disk per device (File Media + Sesi WhatsApp + Estimasi Chat DB)
     */
    public function getStorageUsageByUser($userId, array $devices)
    {
        if (empty($devices)) {
            return [
                'per_device' => [],
                'grand_total_bytes' => 0,
                'grand_total_formatted' => '0 B',
            ];
        }

        $rootDir = dirname(__DIR__, 2);
        $publicDir = $rootDir . '/public/';
        $sessionsRoot = $rootDir . '/server/.sessions/';

        // 1. Statistik pesan & teks DB per device
        $this->db->query("SELECT device_id,
                                 COUNT(id) AS total_messages,
                                 SUM(CASE WHEN media_path IS NOT NULL AND media_path != '' THEN 1 ELSE 0 END) AS media_msg_count,
                                 SUM(LENGTH(COALESCE(message, '')) + 256) AS db_bytes
                          FROM messages
                          WHERE user_id IN ($userId)
                          GROUP BY device_id");
        $msgRows = $this->db->resultSet();
        $msgStatsMap = [];
        foreach ($msgRows as $mr) {
            $msgStatsMap[(int)$mr['device_id']] = [
                'total_messages' => (int)$mr['total_messages'],
                'media_msg_count' => (int)$mr['media_msg_count'],
                'db_bytes' => (int)$mr['db_bytes']
            ];
        }

        // 2. Ukuran file fisik media unik per device & global
        $this->db->query("SELECT DISTINCT device_id, media_path
                          FROM messages
                          WHERE user_id IN ($userId) AND media_path IS NOT NULL AND media_path != ''");
        $mediaRows = $this->db->resultSet();
        $mediaStatsMap = [];
        $globalMediaBytes = 0;
        $seenGlobalFiles = [];
        foreach ($mediaRows as $m) {
            $did = (int)$m['device_id'];
            if (!isset($mediaStatsMap[$did])) {
                $mediaStatsMap[$did] = ['bytes' => 0, 'files' => 0];
            }
            $rel = ltrim(str_replace('\\', '/', $m['media_path']), '/');
            $abs = $publicDir . $rel;
            if (is_file($abs)) {
                $sz = @filesize($abs);
                if ($sz !== false) {
                    $mediaStatsMap[$did]['bytes'] += (int)$sz;
                    $mediaStatsMap[$did]['files']++;
                    if (!isset($seenGlobalFiles[$rel])) {
                        $seenGlobalFiles[$rel] = true;
                        $globalMediaBytes += (int)$sz;
                    }
                }
            }
        }

        // 3. Gabungkan per device (termasuk ukuran folder .sessions/<session_id>)
        $perDevice = [];
        $grandTotalNonMedia = 0;

        foreach ($devices as $dev) {
            $did = (int)$dev['id'];
            $sid = $dev['session_id'] ?? '';

            $sessionBytes = 0;
            if (!empty($sid)) {
                $sessDir = $sessionsRoot . basename($sid);
                if (is_dir($sessDir)) {
                    try {
                        $it = new RecursiveIteratorIterator(
                            new RecursiveDirectoryIterator($sessDir, FilesystemIterator::SKIP_DOTS)
                        );
                        foreach ($it as $file) {
                            if ($file->isFile()) {
                                $sessionBytes += (int)$file->getSize();
                            }
                        }
                    } catch (\Throwable $e) { }
                }
            }

            $mediaBytes = $mediaStatsMap[$did]['bytes'] ?? 0;
            $mediaFiles = $mediaStatsMap[$did]['files'] ?? 0;
            $dbBytes    = $msgStatsMap[$did]['db_bytes'] ?? 0;
            $totalMsgs  = $msgStatsMap[$did]['total_messages'] ?? 0;
            $totalBytes = $mediaBytes + $sessionBytes + $dbBytes;

            $grandTotalNonMedia += ($sessionBytes + $dbBytes);

            $perDevice[$did] = [
                'total_bytes'       => $totalBytes,
                'media_bytes'       => $mediaBytes,
                'session_bytes'     => $sessionBytes,
                'db_bytes'          => $dbBytes,
                'media_files'       => $mediaFiles,
                'total_messages'    => $totalMsgs,
                'total_formatted'   => self::formatBytes($totalBytes),
                'media_formatted'   => self::formatBytes($mediaBytes),
                'session_formatted' => self::formatBytes($sessionBytes),
                'db_formatted'      => self::formatBytes($dbBytes),
            ];
        }

        $grandTotalBytes = $globalMediaBytes + $grandTotalNonMedia;

        return [
            'per_device' => $perDevice,
            'grand_total_bytes' => $grandTotalBytes,
            'grand_total_formatted' => self::formatBytes($grandTotalBytes),
        ];
    }

    public function updateName($id, $userId, $name)
    {
        $this->db->query("UPDATE " . $this->table . " SET name = :name WHERE id = :id AND user_id IN ($userId)");
        $this->db->bind('name',    $name);
        $this->db->bind('id',      $id);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function updateToken($id, $userId, $token)
    {
        $this->db->query("UPDATE " . $this->table . " SET token = :token WHERE id = :id AND user_id IN ($userId)");
        $this->db->bind('token',   $token);
        $this->db->bind('id',      $id);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function updateWebhookUrl($id, $userId, $webhookUrl)
    {
        $this->db->query("UPDATE " . $this->table . " SET webhook_url = :webhook_url WHERE id = :id AND user_id IN ($userId)");
        $this->db->bind('webhook_url', $webhookUrl);
        $this->db->bind('id',          $id);
        $this->db->execute();
        return $this->db->rowCount();
    }

    public function getDeviceByToken($token)
    {
        $this->db->query("SELECT * FROM " . $this->table . " WHERE token = :token LIMIT 1");
        $this->db->bind('token', $token);
        return $this->db->single();
    }
}
