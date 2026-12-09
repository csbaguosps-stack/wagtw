<?php
/**
 * WAGTW - Backup Chat Model
 * Handles chat statistics, media size calculations, chunked export writers,
 * daily automatic backup scheduling, and 7-day automatic expiration cleanup.
 */

class Backup_model {
    const AUTO_BACKUP_RETENTION_DAYS    = 7;
    const AUTO_BACKUP_RETENTION_SECONDS = 604800; // 7 * 24 * 60 * 60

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

    // ─── ARCHIVE WRITERS (DIGUNAKAN BAIK MANUAL MAUPUN AUTO BACKUP) ───────────

    public function writeCsvToHandle($handle, $userId, $filters)
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'ID',
            'Waktu',
            'Device ID',
            'Nama Device',
            'Nomor Device',
            'Nomor Kontak',
            'Arah',
            'Tipe Pesan',
            'Isi Pesan',
            'Path Media',
            'Status',
            'WA Message ID'
        ]);

        $lastId = 0;
        while (true) {
            $rows = $this->fetchMessagesChunk($userId, $filters, $lastId, 1000);
            if (empty($rows)) break;

            foreach ($rows as $r) {
                $lastId = intval($r['id']);
                fputcsv($handle, [
                    $r['id'],
                    $r['created_at'],
                    $r['device_id'],
                    $r['device_name'],
                    !empty($r['device_phone']) ? "'" . $r['device_phone'] : '-',
                    !empty($r['contact_phone']) ? "'" . $r['contact_phone'] : '-',
                    $r['direction'] === 'out' ? 'Keluar (Out)' : 'Masuk (In)',
                    $r['msg_type'] ?? 'text',
                    $r['message'] ?? '',
                    $r['media_path'] ?? '',
                    $r['status'] ?? '',
                    $r['wa_msg_id'] ?? ''
                ]);
            }

            if (count($rows) < 1000) break;
        }
    }

    public function writeJsonToHandle($handle, $userId, $filters, $scopeTitle, $summary, $exportedBy = [], $mediaMap = [])
    {
        $meta = [
            'backup_version' => '3.3.0',
            'exported_at'    => date('c'),
            'exported_by'    => $exportedBy,
            'scope'          => $scopeTitle,
            'filters'        => $filters,
            'summary'        => $summary
        ];

        fwrite($handle, "{\n  \"meta\": " . json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ",\n  \"messages\": [\n");

        $lastId = 0;
        $first  = true;
        while (true) {
            $rows = $this->fetchMessagesChunk($userId, $filters, $lastId, 1000);
            if (empty($rows)) break;

            foreach ($rows as $r) {
                $lastId = intval($r['id']);
                $mediaPath = $r['media_path'] ?? null;
                $item = [
                    'id'                 => intval($r['id']),
                    'device_id'          => intval($r['device_id']),
                    'device_name'        => $r['device_name'],
                    'device_phone'       => $r['device_phone'],
                    'contact_phone'      => $r['contact_phone'],
                    'from_phone'         => $r['from_phone'],
                    'to_phone'           => $r['to_phone'],
                    'direction'          => $r['direction'],
                    'msg_type'           => $r['msg_type'] ?? 'text',
                    'message'            => $r['message'] ?? '',
                    'media_path'         => $mediaPath,
                    'media_archive_path' => ($mediaPath && isset($mediaMap[$mediaPath])) ? $mediaMap[$mediaPath] : null,
                    'status'             => $r['status'] ?? '',
                    'wa_msg_id'          => $r['wa_msg_id'] ?? null,
                    'created_at'         => $r['created_at']
                ];
                $prefix = $first ? "    " : ",\n    ";
                $first  = false;
                fwrite($handle, $prefix . json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }

            if (count($rows) < 1000) break;
        }

        fwrite($handle, "\n  ]\n}\n");
    }

    public function writeHtmlToHandle($handle, $userId, $filters, $scopeTitle, $summary, $mediaMap = [])
    {
        $groups = $this->getConversationGroups($userId, $filters);

        $esc = function ($val) {
            return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
        };

        $dateRangeText = (!empty($filters['start_date']) || !empty($filters['end_date']))
            ? (($filters['start_date'] ?: 'Awal') . ' s/d ' . ($filters['end_date'] ?: 'Sekarang'))
            : 'Seluruh Riwayat';

        fwrite($handle, "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n<meta charset=\"UTF-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n");
        fwrite($handle, "<title>Backup Chat - " . $esc($scopeTitle) . "</title>\n<style>");
        fwrite($handle, "body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#efeae2;margin:0;color:#111b21}");
        fwrite($handle, ".topbar{background:#008069;color:#fff;padding:18px 24px;box-shadow:0 2px 8px rgba(0,0,0,.15)}");
        fwrite($handle, ".topbar h1{margin:0 0 6px;font-size:20px}.meta{font-size:12px;opacity:.9;display:flex;flex-wrap:wrap;gap:14px}");
        fwrite($handle, ".toolbar{background:#fff;padding:12px 24px;border-bottom:1px solid #d1d7db;position:sticky;top:0;z-index:10;display:flex;gap:12px;align-items:center}");
        fwrite($handle, ".toolbar input{flex:1;max-width:420px;padding:8px 12px;border:1px solid #d1d7db;border-radius:8px;font-size:13px}");
        fwrite($handle, ".wrap{max-width:960px;margin:20px auto;padding:0 16px 40px}");
        fwrite($handle, ".thread{background:#fff;border-radius:12px;margin-bottom:18px;box-shadow:0 1px 4px rgba(0,0,0,.08);overflow:hidden;border:1px solid #e2e8f0}");
        fwrite($handle, ".thread-hd{background:#f0f2f5;padding:12px 16px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}");
        fwrite($handle, ".thread-title{font-weight:700;font-size:14px}.thread-sub{font-size:12px;color:#54656f}");
        fwrite($handle, ".msgs{padding:14px 16px;background:#efeae2;display:flex;flex-direction:column;gap:8px}");
        fwrite($handle, ".row{display:flex}.row.out{justify-content:flex-end}.row.in{justify-content:flex-start}");
        fwrite($handle, ".bubble{max-width:78%;padding:8px 11px;border-radius:10px;font-size:13px;line-height:1.45;box-shadow:0 1px 1px rgba(0,0,0,.1);word-break:break-word;white-space:pre-wrap}");
        fwrite($handle, ".row.out .bubble{background:#d9fdd3;border-top-right-radius:2px}.row.in .bubble{background:#fff;border-top-left-radius:2px}");
        fwrite($handle, ".time{display:block;text-align:right;font-size:10px;color:#667781;margin-top:4px}");
        fwrite($handle, ".media-box{margin-bottom:6px}.media-box img,.media-box video{max-width:280px;max-height:260px;border-radius:8px;display:block}");
        fwrite($handle, ".media-link{display:inline-block;padding:5px 10px;background:rgba(0,0,0,.06);border-radius:6px;font-size:12px;color:#0b5394;text-decoration:none}");
        fwrite($handle, "</style>\n</head>\n<body>\n");

        fwrite($handle, "<div class=\"topbar\"><h1>Arsip Backup Chat WhatsApp</h1><div class=\"meta\">");
        fwrite($handle, "<span><strong>Scope:</strong> " . $esc($scopeTitle) . "</span>");
        fwrite($handle, "<span><strong>Periode:</strong> " . $esc($dateRangeText) . "</span>");
        fwrite($handle, "<span><strong>Total Pesan:</strong> " . number_format($summary['total_messages']) . "</span>");
        fwrite($handle, "<span><strong>Total Kontak:</strong> " . number_format($summary['total_contacts']) . "</span>");
        fwrite($handle, "<span><strong>Diekspor:</strong> " . $esc(date('Y-m-d H:i:s')) . "</span>");
        fwrite($handle, "</div></div>\n");

        fwrite($handle, "<div class=\"toolbar\"><input type=\"text\" id=\"searchThread\" placeholder=\"Cari nomor kontak atau nama device...\" oninput=\"filterThreads(this.value)\"><span style=\"font-size:12px;color:#667781\">" . count($groups) . " percakapan</span></div>\n");
        fwrite($handle, "<div class=\"wrap\">\n");

        if (empty($groups)) {
            fwrite($handle, "<div style=\"background:#fff;padding:24px;border-radius:12px;text-align:center;color:#667781\">Tidak ada pesan yang sesuai dengan filter backup.</div>");
        }

        foreach ($groups as $g) {
            $devId   = intval($g['device_id']);
            $contact = (string)($g['contact_phone'] ?? '');
            $searchAttr = strtolower($contact . ' ' . ($g['device_name'] ?? '') . ' ' . ($g['device_phone'] ?? ''));

            fwrite($handle, "<div class=\"thread\" data-search=\"" . $esc($searchAttr) . "\">");
            fwrite($handle, "<div class=\"thread-hd\"><div><div class=\"thread-title\">+" . $esc(ltrim($contact, '+')) . "</div>");
            fwrite($handle, "<div class=\"thread-sub\">Device: " . $esc($g['device_name']) . (!empty($g['device_phone']) ? ' (+' . $esc($g['device_phone']) . ')' : '') . "</div></div>");
            fwrite($handle, "<div class=\"thread-sub\">" . intval($g['msg_count']) . " pesan • " . $esc($g['last_at']) . "</div></div>\n");
            fwrite($handle, "<div class=\"msgs\">\n");

            $lastId = 0;
            while (true) {
                $msgs = $this->fetchConversationMessagesChunk($userId, $devId, $contact, $filters, $lastId, 1000);
                if (empty($msgs)) break;

                foreach ($msgs as $m) {
                    $lastId = intval($m['id']);
                    $dirCls = ($m['direction'] === 'out') ? 'out' : 'in';
                    $msgType = $m['msg_type'] ?? 'text';
                    $mediaPath = $m['media_path'] ?? '';
                    $archiveMedia = ($mediaPath !== '' && isset($mediaMap[$mediaPath])) ? $mediaMap[$mediaPath] : '';

                    fwrite($handle, "<div class=\"row {$dirCls}\"><div class=\"bubble\">");
                    if ($archiveMedia !== '') {
                        $mUrl = $esc($archiveMedia);
                        if ($msgType === 'image' || $msgType === 'sticker') {
                            fwrite($handle, "<div class=\"media-box\"><a href=\"{$mUrl}\" target=\"_blank\"><img src=\"{$mUrl}\" alt=\"media\"></a></div>");
                        } elseif ($msgType === 'video') {
                            fwrite($handle, "<div class=\"media-box\"><video controls src=\"{$mUrl}\"></video></div>");
                        } elseif ($msgType === 'audio') {
                            fwrite($handle, "<div class=\"media-box\"><audio controls src=\"{$mUrl}\"></audio></div>");
                        } else {
                            fwrite($handle, "<div class=\"media-box\"><a class=\"media-link\" href=\"{$mUrl}\" target=\"_blank\">📎 " . $esc(basename($archiveMedia)) . "</a></div>");
                        }
                    } elseif ($mediaPath !== '') {
                        fwrite($handle, "<div class=\"media-box\"><span style=\"font-size:11px;color:#667781\">[Lampiran: " . $esc(basename($mediaPath)) . "]</span></div>");
                    }

                    $bodyText = trim((string)($m['message'] ?? ''));
                    if ($bodyText !== '') {
                        fwrite($handle, $esc($bodyText));
                    }
                    fwrite($handle, "<span class=\"time\">" . $esc($m['created_at']) . " • " . $esc($m['status'] ?? '') . "</span>");
                    fwrite($handle, "</div></div>\n");
                }

                if (count($msgs) < 1000) break;
            }

            fwrite($handle, "</div></div>\n");
        }

        fwrite($handle, "</div>\n<script>function filterThreads(q){q=(q||'').toLowerCase().trim();document.querySelectorAll('.thread').forEach(function(el){el.style.display=!q||(el.getAttribute('data-search')||'').indexOf(q)!==-1?'':'none';});}</script>\n</body>\n</html>");
    }

    /**
     * Bangun arsip ZIP ke file tujuan di disk (digunakan oleh download manual & auto backup)
     */
    public function buildZipArchiveToFile($destZipPath, $userId, $filters, $scopeTitle, $includeMedia = true, $exportedBy = [])
    {
        if (!class_exists('ZipArchive')) {
            return false;
        }

        $tmpDir  = sys_get_temp_dir();
        $tmpCsv  = tempnam($tmpDir, 'wagtw_csv_');
        $tmpJson = tempnam($tmpDir, 'wagtw_jsn_');
        $tmpHtml = tempnam($tmpDir, 'wagtw_htm_');

        $cleanupTemps = function () use ($tmpCsv, $tmpJson, $tmpHtml) {
            foreach ([$tmpCsv, $tmpJson, $tmpHtml] as $f) {
                if ($f && is_file($f)) @unlink($f);
            }
        };

        $summary = $this->getSummaryStats($userId, $filters);

        $mediaMap    = [];
        $mediaAbsMap = [];
        if ($includeMedia) {
            $lastId = 0;
            while (true) {
                $rows = $this->fetchMessagesChunk($userId, $filters, $lastId, 2000);
                if (empty($rows)) break;
                foreach ($rows as $r) {
                    $lastId = intval($r['id']);
                    $mp = trim((string)($r['media_path'] ?? ''));
                    if ($mp === '' || isset($mediaMap[$mp])) continue;

                    $real = $this->resolveSafeMediaFilePath($mp);
                    if ($real !== null) {
                        $cleanRel = ltrim(str_replace('\\', '/', $mp), '/');
                        $cleanRel = preg_replace('/^uploads\/waweb\//', '', $cleanRel);
                        $cleanRel = preg_replace('/^uploads\//', '', $cleanRel);
                        $zipRel = 'media/' . $cleanRel;
                        $mediaMap[$mp] = $zipRel;
                        $mediaAbsMap[$zipRel] = $real;
                    }
                }
                if (count($rows) < 2000) break;
            }
        }

        $hCsv = fopen($tmpCsv, 'w');
        $this->writeCsvToHandle($hCsv, $userId, $filters);
        fclose($hCsv);

        $hJson = fopen($tmpJson, 'w');
        $this->writeJsonToHandle($hJson, $userId, $filters, $scopeTitle, $summary, $exportedBy, $mediaMap);
        fclose($hJson);

        $hHtml = fopen($tmpHtml, 'w');
        $this->writeHtmlToHandle($hHtml, $userId, $filters, $scopeTitle, $summary, $mediaMap);
        fclose($hHtml);

        $zip = new ZipArchive();
        if ($zip->open($destZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $cleanupTemps();
            return false;
        }

        $readmeContent = "WAGTW Chat Backup Archive\n"
            . "=========================\n"
            . "Exported At   : " . date('Y-m-d H:i:s') . "\n"
            . "Exported By   : " . ($exportedBy['name'] ?? 'System') . " (" . ($exportedBy['role'] ?? 'auto') . ")\n"
            . "Scope         : " . $scopeTitle . "\n"
            . "Total Messages: " . $summary['total_messages'] . "\n"
            . "Total Contacts: " . $summary['total_contacts'] . "\n"
            . "Media Files   : " . count($mediaAbsMap) . " (" . $summary['media_size_formatted'] . ")\n"
            . "Retention     : " . self::AUTO_BACKUP_RETENTION_DAYS . " Hari (Auto Backup)\n\n"
            . "Contents:\n"
            . "- chats.html : Open in any browser for WhatsApp-style offline archive viewer\n"
            . "- chats.json : Structured full backup JSON\n"
            . "- chats.csv  : Excel-ready UTF-8 CSV table\n"
            . "- media/     : Attached photos, videos, audio, and documents\n";

        $zip->addFromString('README.txt', $readmeContent);
        $zip->addFile($tmpCsv, 'chats.csv');
        $zip->addFile($tmpJson, 'chats.json');
        $zip->addFile($tmpHtml, 'chats.html');

        foreach ($mediaAbsMap as $zipRel => $absFile) {
            $zip->addFile($absFile, $zipRel);
        }

        $zip->close();
        $cleanupTemps();

        return is_file($destZipPath);
    }

    /**
     * Tulis arsip sesuai format ('zip' / 'html' / 'json' / 'csv') ke path file di disk
     */
    public function writeBackupFileToDisk($destPath, $userId, $filters, $scopeTitle, $format = 'zip', $includeMedia = true, $exportedBy = [])
    {
        $format = strtolower($format);
        if ($format === 'zip' && class_exists('ZipArchive')) {
            return $this->buildZipArchiveToFile($destPath, $userId, $filters, $scopeTitle, $includeMedia, $exportedBy);
        }

        $summary = $this->getSummaryStats($userId, $filters);
        $fp = @fopen($destPath, 'w');
        if (!$fp) return false;

        if ($format === 'csv') {
            $this->writeCsvToHandle($fp, $userId, $filters);
        } elseif ($format === 'html') {
            $this->writeHtmlToHandle($fp, $userId, $filters, $scopeTitle, $summary, []);
        } else {
            $this->writeJsonToHandle($fp, $userId, $filters, $scopeTitle, $summary, $exportedBy, []);
        }

        fclose($fp);
        return is_file($destPath);
    }

    // ─── AUTO BACKUP HARIAN (1X/HARI) & RETENSI OTOMATIS 7 HARI ───────────────

    public function getBackupRootDir()
    {
        $dir = dirname(__DIR__, 2) . '/storage/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "# Block direct HTTP access\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
        }
        $indexFile = $dir . '/index.html';
        if (!is_file($indexFile)) {
            @file_put_contents($indexFile, '');
        }
        return $dir;
    }

    public function getUserBackupDir($ownerUserId)
    {
        $root = $this->getBackupRootDir();
        $dir  = $root . '/user_' . intval($ownerUserId);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function getAutoBackupConfig($ownerUserId)
    {
        $root = $this->getBackupRootDir();
        $file = $root . '/config_user_' . intval($ownerUserId) . '.json';
        $defaults = [
            'enabled'        => true,
            'mode'           => 'all', // 'all' | 'per_device'
            'format'         => class_exists('ZipArchive') ? 'zip' : 'html',
            'include_media'  => true,
            'retention_days' => self::AUTO_BACKUP_RETENTION_DAYS,
            'updated_at'     => null,
        ];

        if (is_file($file)) {
            $parsed = json_decode(@file_get_contents($file), true);
            if (is_array($parsed)) {
                $defaults['enabled']       = isset($parsed['enabled']) ? (bool)$parsed['enabled'] : true;
                $defaults['mode']          = in_array($parsed['mode'] ?? '', ['all', 'per_device'], true) ? $parsed['mode'] : 'all';
                $fmt                       = strtolower($parsed['format'] ?? 'zip');
                if (in_array($fmt, ['zip', 'html', 'json', 'csv'], true)) {
                    $defaults['format'] = ($fmt === 'zip' && !class_exists('ZipArchive')) ? 'html' : $fmt;
                }
                $defaults['include_media'] = isset($parsed['include_media']) ? (bool)$parsed['include_media'] : true;
                $defaults['updated_at']    = $parsed['updated_at'] ?? null;
            }
        }
        $defaults['retention_days'] = self::AUTO_BACKUP_RETENTION_DAYS;
        return $defaults;
    }

    public function saveAutoBackupConfig($ownerUserId, $input)
    {
        $root = $this->getBackupRootDir();
        $file = $root . '/config_user_' . intval($ownerUserId) . '.json';

        $fmt = strtolower(trim($input['format'] ?? 'zip'));
        if (!in_array($fmt, ['zip', 'html', 'json', 'csv'], true)) {
            $fmt = class_exists('ZipArchive') ? 'zip' : 'html';
        }
        if ($fmt === 'zip' && !class_exists('ZipArchive')) {
            $fmt = 'html';
        }

        $cfg = [
            'enabled'        => !empty($input['enabled']),
            'mode'           => in_array($input['mode'] ?? '', ['all', 'per_device'], true) ? $input['mode'] : 'all',
            'format'         => $fmt,
            'include_media'  => !empty($input['include_media']),
            'retention_days' => self::AUTO_BACKUP_RETENTION_DAYS,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        @file_put_contents($file, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        return $cfg;
    }

    /**
     * Hapus otomatis semua file backup yang usianya sudah >= 7 hari
     */
    public function cleanupExpiredAutoBackups()
    {
        $root = $this->getBackupRootDir();
        $now  = time();
        $deletedCount = 0;
        $freedBytes   = 0;

        $userDirs = glob($root . '/user_*', GLOB_ONLYDIR) ?: [];
        foreach ($userDirs as $dir) {
            $files = glob($dir . '/AutoBackup_*.*') ?: [];
            foreach ($files as $f) {
                if (!is_file($f)) continue;
                $mtime = @filemtime($f) ?: $now;
                if (($now - $mtime) >= self::AUTO_BACKUP_RETENTION_SECONDS) {
                    $size = @filesize($f) ?: 0;
                    if (@unlink($f)) {
                        $deletedCount++;
                        $freedBytes += $size;
                    }
                }
            }
        }

        return [
            'deleted_count' => $deletedCount,
            'freed_bytes'   => $freedBytes,
        ];
    }

    /**
     * Daftar file auto-backup yang masih berlaku (<= 7 hari) untuk user login saat ini
     */
    public function getAutoBackupFiles($ownerUserId)
    {
        // Pastikan file expired > 7 hari dibersihkan terlebih dahulu
        $this->cleanupExpiredAutoBackups();

        $dir = $this->getUserBackupDir($ownerUserId);
        $files = glob($dir . '/AutoBackup_*.*') ?: [];
        $now = time();
        $list = [];

        foreach ($files as $f) {
            if (!is_file($f)) continue;
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (!in_array($ext, ['zip', 'html', 'json', 'csv'], true)) continue;

            $mtime     = @filemtime($f) ?: $now;
            $expiresAt = $mtime + self::AUTO_BACKUP_RETENTION_SECONDS;
            $remSec    = max(0, $expiresAt - $now);

            $days  = floor($remSec / 86400);
            $hours = floor(($remSec % 86400) / 3600);
            $mins  = floor(($remSec % 3600) / 60);

            if ($days > 0) {
                $remLabel = "{$days} hari {$hours} jam lagi";
            } elseif ($hours > 0) {
                $remLabel = "{$hours} jam {$mins} mnt lagi";
            } else {
                $remLabel = "{$mins} menit lagi";
            }

            $size = @filesize($f) ?: 0;
            $list[] = [
                'filename'          => basename($f),
                'format'            => strtoupper($ext),
                'size_bytes'        => $size,
                'size_formatted'    => self::formatBytes($size),
                'created_at'        => date('Y-m-d H:i:s', $mtime),
                'expires_at'        => date('Y-m-d H:i:s', $expiresAt),
                'remaining_seconds' => $remSec,
                'remaining_label'   => $remLabel,
                'mtime'             => $mtime,
            ];
        }

        usort($list, function ($a, $b) {
            return $b['mtime'] <=> $a['mtime'];
        });

        return $list;
    }

    /**
     * Resolve path aman untuk download/hapus file auto-backup milik ownerUserId
     */
    public function resolveUserAutoBackupFile($ownerUserId, $filename)
    {
        $base = basename((string)$filename);
        if ($base === '' || $base !== (string)$filename || strpos($base, 'AutoBackup_') !== 0) {
            return null;
        }
        $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
        if (!in_array($ext, ['zip', 'html', 'json', 'csv'], true)) {
            return null;
        }

        $userDir  = realpath($this->getUserBackupDir($ownerUserId));
        if ($userDir === false) return null;

        $target = realpath($userDir . '/' . $base);
        if ($target === false || strpos($target, $userDir) !== 0 || !is_file($target)) {
            return null;
        }
        return $target;
    }

    /**
     * Hitung visible user IDs string berdasarkan role tanpa bergantung pada $_SESSION (aman untuk Cron)
     */
    public function getVisibleUserIdsStringForRole($userId, $role)
    {
        $userId = intval($userId);
        if ($role === 'super_admin') {
            $this->db->query("SELECT id FROM users");
            $rows = $this->db->resultSet() ?: [];
            $ids = array_map(function ($r) { return intval($r['id']); }, $rows);
            return empty($ids) ? '0' : implode(',', $ids);
        }

        if ($role === 'admin') {
            $this->db->query("SELECT id FROM users WHERE parent_id = :pid");
            $this->db->bind('pid', $userId);
            $rows = $this->db->resultSet() ?: [];
            $ids = [$userId];
            foreach ($rows as $r) {
                $ids[] = intval($r['id']);
            }
            return implode(',', array_unique($ids));
        }

        return (string)$userId;
    }

    /**
     * Pengecekan ringan (dipanggil dari keepalive/cron): hanya jalan penuh jika hari baru atau >1 jam belum bersih-bersih
     */
    public function runScheduledAutoBackupIfDue()
    {
        $root        = $this->getBackupRootDir();
        $globalStamp = $root . '/.last_global_date';
        $checkStamp  = $root . '/.last_cycle_ts';
        $today       = date('Y-m-d');
        $now         = time();

        $lastDate = is_file($globalStamp) ? trim(@file_get_contents($globalStamp)) : '';
        $lastTs   = is_file($checkStamp) ? intval(@file_get_contents($checkStamp)) : 0;

        if ($lastDate === $today && ($now - $lastTs) < 3600) {
            return ['status' => 'skipped_recent', 'created' => 0, 'deleted_expired' => 0];
        }

        return $this->runScheduledAutoBackup(false, null);
    }

    /**
     * Eksekusi backup otomatis harian (1x/hari) & pembersihan file kedaluwarsa (>7 hari)
     */
    public function runScheduledAutoBackup($force = false, $onlyOwnerUserId = null)
    {
        $root     = $this->getBackupRootDir();
        $lockFile = $root . '/.autobackup.lock';
        $lockFp   = @fopen($lockFile, 'c+');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            fclose($lockFp);
            return ['status' => 'busy', 'created' => 0, 'deleted_expired' => 0];
        }

        $cleanup = $this->cleanupExpiredAutoBackups();
        $created = 0;
        $today   = date('Y-m-d');

        try {
            $sql = "SELECT id, name, username, role FROM users WHERE role IN ('super_admin', 'admin') AND status = 'active'";
            if ($onlyOwnerUserId !== null) {
                $sql .= " AND id = :only_id";
            }
            $this->db->query($sql);
            if ($onlyOwnerUserId !== null) {
                $this->db->bind('only_id', intval($onlyOwnerUserId));
            }
            $owners = $this->db->resultSet() ?: [];

            foreach ($owners as $owner) {
                $oid = intval($owner['id']);
                $cfg = $this->getAutoBackupConfig($oid);
                if (!$force && empty($cfg['enabled'])) {
                    continue;
                }

                $userDir    = $this->getUserBackupDir($oid);
                $markerFile = $userDir . '/.last_run_date';
                $lastRun    = is_file($markerFile) ? trim(@file_get_contents($markerFile)) : '';
                if (!$force && $lastRun === $today) {
                    continue;
                }

                $visibleIds = $this->getVisibleUserIdsStringForRole($oid, $owner['role']);
                $fmt        = $cfg['format'];
                if ($fmt === 'zip' && !class_exists('ZipArchive')) {
                    $fmt = 'html';
                }
                $ext = $fmt;
                $incMedia   = !empty($cfg['include_media']);
                $exportedBy = [
                    'user_id' => $oid,
                    'name'    => $owner['name'] ?: $owner['username'],
                    'role'    => $owner['role'],
                    'trigger' => $force ? 'manual_auto_backup' : 'daily_cron'
                ];
                $stamp = date('Y-m-d_His');

                if ($cfg['mode'] === 'per_device') {
                    $devices = $this->getDevicesWithChatStats($visibleIds);
                    foreach ($devices as $dev) {
                        if (intval($dev['total_messages'] ?? 0) <= 0) continue;
                        $devId   = intval($dev['id']);
                        $safeDev = preg_replace('/[^a-zA-Z0-9_-]/', '_', $dev['name'] ?: ('Device_' . $devId));
                        $safeDev = trim($safeDev, '_') ?: ('Device_' . $devId);
                        $scope   = ($dev['name'] ?: ('Device #' . $devId)) . (!empty($dev['phone']) ? ' (+' . $dev['phone'] . ')' : '');
                        $dest    = $userDir . "/AutoBackup_dev{$devId}_{$safeDev}_{$stamp}.{$ext}";

                        if ($this->writeBackupFileToDisk($dest, $visibleIds, ['device_id' => $devId], $scope, $fmt, $incMedia, $exportedBy)) {
                            $created++;
                        }
                    }
                } else {
                    $summary = $this->getSummaryStats($visibleIds, []);
                    if (intval($summary['total_messages'] ?? 0) > 0) {
                        $scope = 'Semua Device (' . ($owner['role'] === 'super_admin' ? 'Global Super Admin' : 'Scope Admin') . ')';
                        $dest  = $userDir . "/AutoBackup_Semua_Device_{$stamp}.{$ext}";
                        if ($this->writeBackupFileToDisk($dest, $visibleIds, ['device_id' => 0], $scope, $fmt, $incMedia, $exportedBy)) {
                            $created++;
                        }
                    }
                }

                @file_put_contents($markerFile, $today);
            }

            if ($onlyOwnerUserId === null) {
                @file_put_contents($root . '/.last_global_date', $today);
            }
            @file_put_contents($root . '/.last_cycle_ts', (string)time());
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }

        return [
            'status'          => 'success',
            'created'         => $created,
            'deleted_expired' => $cleanup['deleted_count'],
            'freed_bytes'     => $cleanup['freed_bytes'],
            'retention_days'  => self::AUTO_BACKUP_RETENTION_DAYS,
            'checked_at'      => date('Y-m-d H:i:s'),
        ];
    }

    // ─── RESTORE CHAT SESUAI DEVICE ──────────────────────────────────────────

    /**
     * Analisa isi file backup (.zip / .json / .csv) dan daftar device sumber di dalamnya
     */
    public function inspectBackupFile($filePath, $ext, $visibleUserIdStr)
    {
        $parsed = $this->parseBackupArchiveData($filePath, $ext);
        if (!$parsed['ok']) {
            return $parsed;
        }

        $visibleDevices = $this->getDevicesWithChatStats($visibleUserIdStr);
        $byId = [];
        $byPhone = [];
        foreach ($visibleDevices as $vd) {
            $byId[intval($vd['id'])] = $vd;
            $norm = preg_replace('/[^0-9]/', '', (string)($vd['phone'] ?? ''));
            if ($norm !== '') {
                $byPhone[$norm] = $vd;
            }
        }

        $sourceMap = [];
        foreach ($parsed['messages'] as $m) {
            $srcId    = intval($m['device_id'] ?? 0);
            $srcName  = trim((string)($m['device_name'] ?? ''));
            $srcPhone = preg_replace('/[^0-9]/', '', (string)($m['device_phone'] ?? ''));
            $key      = $srcId . '|' . $srcPhone . '|' . $srcName;

            if (!isset($sourceMap[$key])) {
                $matched = null;
                if ($srcId > 0 && isset($byId[$srcId])) {
                    $matched = $byId[$srcId];
                } elseif ($srcPhone !== '' && isset($byPhone[$srcPhone])) {
                    $matched = $byPhone[$srcPhone];
                }

                $sourceMap[$key] = [
                    'source_key'         => $key,
                    'source_device_id'   => $srcId,
                    'device_name'        => $srcName ?: ($srcId > 0 ? "Device #{$srcId}" : 'Device Tidak Diketahui'),
                    'device_phone'       => $srcPhone,
                    'message_count'      => 0,
                    'media_count'        => 0,
                    'matched_device_id'  => $matched ? intval($matched['id']) : 0,
                    'matched_device_name'=> $matched ? ($matched['name'] ?: ('Device #' . $matched['id'])) : null,
                ];
            }

            $sourceMap[$key]['message_count']++;
            if (!empty($m['media_path']) || !empty($m['media_archive_path'])) {
                $sourceMap[$key]['media_count']++;
            }
        }

        return [
            'ok'                   => true,
            'format'               => $ext,
            'total_messages'       => count($parsed['messages']),
            'media_entries_in_zip' => $parsed['zip_media_count'],
            'source_devices'       => array_values($sourceMap),
        ];
    }

    /**
     * Eksekusi restore chat (& media dari ZIP jika ada) ke target device tertentu atau auto-match
     */
    public function executeRestoreFromFile($filePath, $ext, $visibleUserIdStr, $options = [])
    {
        $parsed = $this->parseBackupArchiveData($filePath, $ext);
        if (!$parsed['ok']) {
            return $parsed;
        }

        $targetDeviceId = intval($options['target_device_id'] ?? 0);
        $sourceKey      = trim((string)($options['source_key'] ?? 'all'));
        $sourceDeviceId = isset($options['source_device_id']) && $options['source_device_id'] !== '' ? intval($options['source_device_id']) : null;
        $skipDuplicates = !isset($options['skip_duplicates']) || (bool)$options['skip_duplicates'];
        $restoreMedia   = !isset($options['restore_media']) || (bool)$options['restore_media'];

        $visibleDevices = $this->getDevicesWithChatStats($visibleUserIdStr);
        $byId    = [];
        $byPhone = [];
        foreach ($visibleDevices as $vd) {
            $byId[intval($vd['id'])] = $vd;
            $norm = preg_replace('/[^0-9]/', '', (string)($vd['phone'] ?? ''));
            if ($norm !== '') {
                $byPhone[$norm] = $vd;
            }
        }

        $explicitTarget = null;
        if ($targetDeviceId > 0) {
            if (!isset($byId[$targetDeviceId])) {
                return ['ok' => false, 'message' => 'Device tujuan tidak ditemukan atau akses ditolak.'];
            }
            $explicitTarget = $byId[$targetDeviceId];
        }

        $zip = null;
        if ($ext === 'zip' && $restoreMedia && class_exists('ZipArchive')) {
            $z = new ZipArchive();
            if ($z->open($filePath) === true) {
                $zip = $z;
            }
        }

        $allowedTypes  = ['text', 'image', 'audio', 'video', 'document', 'location', 'sticker', 'vcard', 'button', 'list', 'other'];
        $allowedStatus = ['pending', 'sent', 'delivered', 'read', 'played', 'failed'];

        $inserted               = 0;
        $updated                = 0;
        $skippedDuplicates      = 0;
        $skippedUnmatchedDevice = 0;
        $restoredMediaFiles     = 0;
        $totalProcessed         = 0;
        $extractedMediaCache    = [];
        $targetDevicesUsed      = [];

        foreach ($parsed['messages'] as $m) {
            $mSrcId    = intval($m['device_id'] ?? 0);
            $mSrcName  = trim((string)($m['device_name'] ?? ''));
            $mSrcPhone = preg_replace('/[^0-9]/', '', (string)($m['device_phone'] ?? ''));
            $mKey      = $mSrcId . '|' . $mSrcPhone . '|' . $mSrcName;

            if ($sourceKey !== '' && $sourceKey !== 'all' && $mKey !== $sourceKey) {
                continue;
            }
            if ($sourceDeviceId !== null && $sourceDeviceId > 0 && $mSrcId !== $sourceDeviceId) {
                continue;
            }

            $totalProcessed++;

            // Tentukan device tujuan (spesifik atau auto-match ID / nomor WA)
            $destDev = $explicitTarget;
            if ($destDev === null) {
                if ($mSrcId > 0 && isset($byId[$mSrcId])) {
                    $destDev = $byId[$mSrcId];
                } elseif ($mSrcPhone !== '' && isset($byPhone[$mSrcPhone])) {
                    $destDev = $byPhone[$mSrcPhone];
                }
            }

            if ($destDev === null) {
                $skippedUnmatchedDevice++;
                continue;
            }

            $destDevId   = intval($destDev['id']);
            $destUserId  = intval($destDev['user_id']);
            $destPhone   = preg_replace('/[^0-9]/', '', (string)($destDev['phone'] ?? '')) ?: $mSrcPhone;
            $targetDevicesUsed[$destDevId] = $destDev['name'] ?: ('Device #' . $destDevId);

            $direction = (($m['direction'] ?? '') === 'in') ? 'in' : 'out';
            $contact   = preg_replace('/[^0-9-]/', '', (string)($m['contact_phone'] ?? ''));
            $fromPhone = preg_replace('/[^0-9-]/', '', (string)($m['from_phone'] ?? ''));
            $toPhone   = preg_replace('/[^0-9-]/', '', (string)($m['to_phone'] ?? ''));

            if ($direction === 'in') {
                if ($fromPhone === '') $fromPhone = $contact;
                if ($toPhone === '')   $toPhone   = $destPhone ?: $fromPhone;
            } else {
                if ($toPhone === '')   $toPhone   = $contact;
                if ($fromPhone === '') $fromPhone = $destPhone ?: $toPhone;
            }
            if ($fromPhone === '' || $toPhone === '') {
                continue;
            }

            $msgType = strtolower(trim((string)($m['msg_type'] ?? 'text')));
            if (!in_array($msgType, $allowedTypes, true)) {
                $msgType = 'text';
            }

            $status = strtolower(trim((string)($m['status'] ?? '')));
            if (!in_array($status, $allowedStatus, true)) {
                $status = ($direction === 'out') ? 'sent' : 'delivered';
            }

            $waMsgId = isset($m['wa_msg_id']) ? trim((string)$m['wa_msg_id']) : '';
            if ($waMsgId === '') $waMsgId = null;
            if ($waMsgId !== null && strlen($waMsgId) > 150) {
                $waMsgId = substr($waMsgId, 0, 150);
            }

            $bodyText  = isset($m['message']) ? (string)$m['message'] : '';
            $createdAt = trim((string)($m['created_at'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $createdAt)) {
                $ts = $createdAt !== '' ? strtotime($createdAt) : false;
                $createdAt = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
            }

            // Pulihkan media dari ZIP ke public/uploads/waweb/... bila tersedia
            $mediaPathForDb = !empty($m['media_path']) ? trim((string)$m['media_path']) : null;
            if ($zip !== null && $restoreMedia) {
                $zipEntry = !empty($m['media_archive_path']) ? trim((string)$m['media_archive_path']) : '';
                if ($zipEntry === '' && $mediaPathForDb !== null) {
                    $cleanRel = ltrim(str_replace('\\', '/', $mediaPathForDb), '/');
                    $cleanRel = preg_replace('/^uploads\/waweb\//', '', $cleanRel);
                    $cleanRel = preg_replace('/^uploads\//', '', $cleanRel);
                    $zipEntry = 'media/' . $cleanRel;
                }

                if ($zipEntry !== '') {
                    if (isset($extractedMediaCache[$zipEntry])) {
                        $mediaPathForDb = $extractedMediaCache[$zipEntry];
                    } else {
                        $restoredRel = $this->extractSafeMediaFromZip($zip, $zipEntry, $mediaPathForDb);
                        if ($restoredRel !== null) {
                            $extractedMediaCache[$zipEntry] = $restoredRel['rel'];
                            $mediaPathForDb = $restoredRel['rel'];
                            if (!empty($restoredRel['created'])) {
                                $restoredMediaFiles++;
                            }
                        }
                    }
                }
            }

            // Cek duplikat pesan pada device tujuan
            $existingId = null;
            if ($waMsgId !== null) {
                $this->db->query("SELECT id FROM messages WHERE device_id = :did AND wa_msg_id = :wid LIMIT 1");
                $this->db->bind('did', $destDevId);
                $this->db->bind('wid', $waMsgId);
                $ex = $this->db->single();
                if ($ex && !empty($ex['id'])) {
                    $existingId = intval($ex['id']);
                }
            } else {
                $this->db->query("SELECT id FROM messages
                                  WHERE device_id = :did
                                    AND from_phone = :fp
                                    AND to_phone = :tp
                                    AND direction = :dir
                                    AND created_at = :ca
                                    AND COALESCE(message, '') = :msg
                                  LIMIT 1");
                $this->db->bind('did', $destDevId);
                $this->db->bind('fp', $fromPhone);
                $this->db->bind('tp', $toPhone);
                $this->db->bind('dir', $direction);
                $this->db->bind('ca', $createdAt);
                $this->db->bind('msg', $bodyText);
                $ex = $this->db->single();
                if ($ex && !empty($ex['id'])) {
                    $existingId = intval($ex['id']);
                }
            }

            if ($existingId !== null) {
                if ($skipDuplicates) {
                    $skippedDuplicates++;
                    continue;
                }
                $this->db->query("UPDATE messages
                                  SET msg_type = :mt,
                                      message = :msg,
                                      media_path = COALESCE(:mp, media_path),
                                      status = :st,
                                      updated_at = NOW()
                                  WHERE id = :id");
                $this->db->bind('mt', $msgType);
                $this->db->bind('msg', $bodyText);
                $this->db->bind('mp', $mediaPathForDb);
                $this->db->bind('st', $status);
                $this->db->bind('id', $existingId);
                $this->db->execute();
                $updated++;
                continue;
            }

            $contactForGroup = ($direction === 'in') ? $fromPhone : $toPhone;
            $isGroup = (strpos($contactForGroup, '-') !== false || strlen($contactForGroup) >= 14) ? 1 : 0;

            $this->db->query("INSERT INTO messages
                                (user_id, device_id, wa_msg_id, from_phone, to_phone, msg_type, message, media_path, direction, status, is_group, is_deleted, webhook_sent, created_at, updated_at)
                              VALUES
                                (:uid, :did, :wid, :fp, :tp, :mt, :msg, :mp, :dir, :st, :grp, 0, 1, :ca, NOW())");
            $this->db->bind('uid', $destUserId);
            $this->db->bind('did', $destDevId);
            $this->db->bind('wid', $waMsgId);
            $this->db->bind('fp', $fromPhone);
            $this->db->bind('tp', $toPhone);
            $this->db->bind('mt', $msgType);
            $this->db->bind('msg', $bodyText);
            $this->db->bind('mp', $mediaPathForDb);
            $this->db->bind('dir', $direction);
            $this->db->bind('st', $status);
            $this->db->bind('grp', $isGroup);
            $this->db->bind('ca', $createdAt);
            $this->db->execute();
            $inserted++;
        }

        if ($zip !== null) {
            $zip->close();
        }

        return [
            'ok'                       => true,
            'total_processed'          => $totalProcessed,
            'inserted'                 => $inserted,
            'updated'                  => $updated,
            'skipped_duplicates'       => $skippedDuplicates,
            'skipped_unmatched_device' => $skippedUnmatchedDevice,
            'restored_media_files'     => $restoredMediaFiles,
            'target_devices_used'      => array_values($targetDevicesUsed),
        ];
    }

    /**
     * Parse pesan dari file backup (.zip / .json / .csv)
     */
    private function parseBackupArchiveData($filePath, $ext)
    {
        $ext = strtolower(trim((string)$ext));
        $messages = [];
        $zipMediaCount = 0;

        if ($ext === 'zip') {
            if (!class_exists('ZipArchive')) {
                return ['ok' => false, 'message' => 'Ekstensi PHP ZipArchive tidak tersedia di server.'];
            }
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                return ['ok' => false, 'message' => 'File arsip ZIP tidak valid atau rusak.'];
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (strpos($entryName, 'media/') === 0 && substr($entryName, -1) !== '/') {
                    $zipMediaCount++;
                }
            }

            $jsonRaw = $zip->getFromName('chats.json');
            if ($jsonRaw !== false) {
                $zip->close();
                return $this->parseJsonStringToMessages($jsonRaw, $zipMediaCount);
            }

            $csvRaw = $zip->getFromName('chats.csv');
            $zip->close();
            if ($csvRaw !== false) {
                $tmp = tempnam(sys_get_temp_dir(), 'wagtw_rcsv_');
                @file_put_contents($tmp, $csvRaw);
                $res = $this->parseCsvFileToMessages($tmp);
                @unlink($tmp);
                return $res;
            }

            return ['ok' => false, 'message' => 'Arsip ZIP tidak berisi chats.json atau chats.csv yang valid.'];
        }

        if ($ext === 'json') {
            $jsonRaw = @file_get_contents($filePath);
            if ($jsonRaw === false) {
                return ['ok' => false, 'message' => 'Gagal membaca file JSON backup.'];
            }
            return $this->parseJsonStringToMessages($jsonRaw, 0);
        }

        if ($ext === 'csv') {
            return $this->parseCsvFileToMessages($filePath);
        }

        return ['ok' => false, 'message' => 'Format file restore harus .zip, .json, atau .csv.'];
    }

    private function parseJsonStringToMessages($jsonRaw, $zipMediaCount = 0)
    {
        $decoded = json_decode($jsonRaw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Format file JSON tidak valid.'];
        }
        $msgs = isset($decoded['messages']) && is_array($decoded['messages'])
            ? $decoded['messages']
            : (isset($decoded[0]) ? $decoded : null);

        if (!is_array($msgs)) {
            return ['ok' => false, 'message' => 'Struktur JSON tidak memiliki daftar messages yang valid.'];
        }

        return [
            'ok'              => true,
            'messages'        => $msgs,
            'zip_media_count' => $zipMediaCount,
        ];
    }

    private function parseCsvFileToMessages($csvFilePath)
    {
        $fp = @fopen($csvFilePath, 'r');
        if (!$fp) {
            return ['ok' => false, 'message' => 'Gagal membuka file CSV backup.'];
        }

        $header = fgetcsv($fp);
        if (!is_array($header) || empty($header)) {
            fclose($fp);
            return ['ok' => false, 'message' => 'File CSV kosong atau header tidak valid.'];
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
        $colIdx = [];
        foreach ($header as $i => $h) {
            $colIdx[strtolower(trim((string)$h))] = $i;
        }

        $getCol = function ($row, $names, $fallbackIdx) use ($colIdx) {
            foreach ($names as $n) {
                if (isset($colIdx[$n]) && isset($row[$colIdx[$n]])) {
                    return trim((string)$row[$colIdx[$n]]);
                }
            }
            return isset($row[$fallbackIdx]) ? trim((string)$row[$fallbackIdx]) : '';
        };

        $messages = [];
        while (($row = fgetcsv($fp)) !== false) {
            if (!is_array($row) || count($row) < 6) continue;

            $dirRaw = strtolower($getCol($row, ['arah', 'direction'], 6));
            $dir    = (strpos($dirRaw, 'masuk') !== false || $dirRaw === 'in') ? 'in' : 'out';

            $devPhone = ltrim($getCol($row, ['nomor device', 'device_phone'], 4), "'");
            $contact  = ltrim($getCol($row, ['nomor kontak', 'contact_phone'], 5), "'");
            if ($devPhone === '-') $devPhone = '';
            if ($contact === '-')  $contact  = '';

            $messages[] = [
                'id'           => intval($getCol($row, ['id'], 0)),
                'created_at'   => $getCol($row, ['waktu', 'created_at'], 1),
                'device_id'    => intval($getCol($row, ['device id', 'device_id'], 2)),
                'device_name'  => $getCol($row, ['nama device', 'device_name'], 3),
                'device_phone' => $devPhone,
                'contact_phone'=> $contact,
                'from_phone'   => $dir === 'in' ? $contact : $devPhone,
                'to_phone'     => $dir === 'out' ? $contact : $devPhone,
                'direction'    => $dir,
                'msg_type'     => $getCol($row, ['tipe pesan', 'msg_type'], 7) ?: 'text',
                'message'      => $getCol($row, ['isi pesan', 'message'], 8),
                'media_path'   => $getCol($row, ['path media', 'media_path'], 9),
                'status'       => $getCol($row, ['status'], 10),
                'wa_msg_id'    => $getCol($row, ['wa message id', 'wa_msg_id'], 11),
            ];
        }
        fclose($fp);

        return [
            'ok'              => true,
            'messages'        => $messages,
            'zip_media_count' => 0,
        ];
    }

    /**
     * Ekstrak file media dari dalam ZIP ke public/uploads/waweb/ secara aman
     */
    private function extractSafeMediaFromZip($zip, $zipEntry, $origDbMediaPath = null)
    {
        $entryClean = ltrim(str_replace('\\', '/', $zipEntry), '/');
        if ($entryClean === '' || strpos($entryClean, 'media/') !== 0 || strpos($entryClean, '..') !== false) {
            return null;
        }

        $ext = strtolower(pathinfo($entryClean, PATHINFO_EXTENSION));
        $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'pht', 'phar', 'pl', 'py', 'jsp', 'asp', 'aspx', 'sh', 'bash', 'cgi', 'exe', 'bat', 'cmd', 'js', 'mjs', 'cjs', 'htm', 'html', 'svg'];
        if ($ext === '' || in_array($ext, $blockedExts, true)) {
            return null;
        }

        $stream = $zip->getStream($zipEntry);
        if (!$stream) {
            $stream = $zip->getStream($entryClean);
        }
        if (!$stream) {
            return null;
        }

        $subRel = preg_replace('/^media\//', '', $entryClean);
        $subParts = array_values(array_filter(explode('/', $subRel), function ($seg) {
            return $seg !== '' && $seg !== '.' && $seg !== '..';
        }));
        if (empty($subParts)) {
            fclose($stream);
            return null;
        }

        $fileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', array_pop($subParts));
        $subFolder = 'restored';
        if (!empty($subParts) && preg_match('/^\d{4}-\d{2}$/', $subParts[0])) {
            $subFolder = $subParts[0];
        } elseif ($origDbMediaPath && preg_match('#uploads/waweb/(\d{4}-\d{2})/#', $origDbMediaPath, $m)) {
            $subFolder = $m[1];
        }

        $relTarget = 'uploads/waweb/' . $subFolder . '/' . $fileName;
        $absDir    = dirname(__DIR__, 2) . '/public/uploads/waweb/' . $subFolder;
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0777, true);
        }
        $absTarget = $absDir . '/' . $fileName;

        $created = false;
        if (!is_file($absTarget)) {
            $outFp = @fopen($absTarget, 'wb');
            if (!$outFp) {
                fclose($stream);
                return null;
            }
            while (!feof($stream)) {
                $chunk = fread($stream, 8192);
                if ($chunk === false) break;
                fwrite($outFp, $chunk);
            }
            fclose($outFp);
            $created = true;
        }
        fclose($stream);

        return ['rel' => $relTarget, 'created' => $created];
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
