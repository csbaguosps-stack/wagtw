<?php
/**
 * WAGTW - Backup Chat Controller
 * Dedicated chat & media backup center restricted exclusively to Super Admin and Admin roles.
 *
 * Coding by cs.baguosps@gmail.com
 * Copyright (c) 2024-2026. All rights reserved.
 */

class Backup extends Controller {

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASEURL . '/auth');
            exit;
        }

        $role = $_SESSION['role'] ?? 'user';
        if (!in_array($role, ['super_admin', 'admin'], true)) {
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
            if ($isAjax) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Akses ditolak: Fitur Backup Chat hanya dapat diakses oleh Super Admin dan Admin.'
                ]);
                exit;
            }
            header('Location: ' . BASEURL . '/dashboard');
            exit;
        }
    }

    /**
     * Halaman utama Backup Chat
     */
    public function index()
    {
        $model  = $this->model('Backup_model');
        $userId = $this->getVisibleUserIdsString();
        $role   = $_SESSION['role'] ?? 'admin';

        $data['title']         = 'Backup Chat - WAGTW';
        $data['role']          = $role;
        $data['devices']       = $model->getDevicesWithChatStats($userId);
        $data['all_summary']   = $model->getSummaryStats($userId, []);
        $data['zip_supported'] = class_exists('ZipArchive');

        if (isset($_GET['ajax']) && $_GET['ajax'] == 'true') {
            $this->view('backup/index', $data);
        } else {
            $this->view('templates/header', $data);
            $this->view('templates/sidebar', $data);
            $this->view('backup/index', $data);
            $this->view('templates/footer');
        }
    }

    /**
     * AJAX: Hitung estimasi jumlah pesan, kontak, dan ukuran media sesuai filter
     */
    public function preview()
    {
        header('Content-Type: application/json');

        $model   = $this->model('Backup_model');
        $userId  = $this->getVisibleUserIdsString();
        $filters = $this->parseFiltersFromRequest();

        if ($filters['device_id'] > 0) {
            $dev = $model->getDeviceById($filters['device_id'], $userId);
            if (!$dev) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => 'Device tidak ditemukan atau akses ditolak.']);
                return;
            }
        }

        $summary = $model->getSummaryStats($userId, $filters);
        echo json_encode([
            'status' => 'success',
            'data'   => $summary
        ]);
    }

    /**
     * Download file backup chat (ZIP lengkap / HTML / JSON / CSV)
     */
    public function download()
    {
        @set_time_limit(0);

        $model        = $this->model('Backup_model');
        $userId       = $this->getVisibleUserIdsString();
        $filters      = $this->parseFiltersFromRequest();
        $format       = strtolower(trim($_GET['format'] ?? 'zip'));
        $includeMedia = !isset($_GET['include_media']) || $_GET['include_media'] !== '0';

        if (!in_array($format, ['zip', 'html', 'json', 'csv'], true)) {
            $format = 'zip';
        }

        $deviceLabel = 'Semua_Device';
        $scopeTitle  = 'Semua Device (' . (($_SESSION['role'] ?? '') === 'super_admin' ? 'Global Super Admin' : 'Scope Admin') . ')';
        if ($filters['device_id'] > 0) {
            $dev = $model->getDeviceById($filters['device_id'], $userId);
            if (!$dev) {
                http_response_code(403);
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Akses ditolak: Device tidak ditemukan dalam scope akun Anda.';
                return;
            }
            $safeDevName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $dev['name'] ?: ('Device_' . $dev['id']));
            $deviceLabel = trim($safeDevName, '_') ?: ('Device_' . $dev['id']);
            $scopeTitle  = ($dev['name'] ?: ('Device #' . $dev['id'])) . (!empty($dev['phone']) ? ' (+' . $dev['phone'] . ')' : '');
        }

        $dateStamp = date('Y-m-d_His');
        $baseName  = "Backup_Chat_{$deviceLabel}_{$dateStamp}";

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if ($format === 'csv') {
            $this->streamCsvBackup($model, $userId, $filters, $baseName . '.csv');
            return;
        }

        if ($format === 'json') {
            $this->streamJsonBackup($model, $userId, $filters, $scopeTitle, $baseName . '.json');
            return;
        }

        if ($format === 'html') {
            $this->streamHtmlBackup($model, $userId, $filters, $scopeTitle, $baseName . '.html');
            return;
        }

        if (!class_exists('ZipArchive')) {
            // Fallback aman jika ZipArchive tidak aktif di PHP server
            $this->streamJsonBackup($model, $userId, $filters, $scopeTitle, $baseName . '.json');
            return;
        }

        $this->streamZipBackup($model, $userId, $filters, $scopeTitle, $baseName . '.zip', $includeMedia);
    }

    private function parseFiltersFromRequest()
    {
        $deviceId  = intval($_GET['device_id'] ?? 0);
        $startDate = trim((string)($_GET['start_date'] ?? ''));
        $endDate   = trim((string)($_GET['end_date'] ?? ''));
        $direction = trim((string)($_GET['direction'] ?? 'all'));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))   $endDate   = '';
        if (!in_array($direction, ['all', 'in', 'out'], true)) $direction = 'all';

        return [
            'device_id'  => $deviceId,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'direction'  => $direction,
        ];
    }

    private function writeCsvToHandle($handle, $model, $userId, $filters)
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
            $rows = $model->fetchMessagesChunk($userId, $filters, $lastId, 1000);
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

    private function streamCsvBackup($model, $userId, $filters, $filename)
    {
        header('Content-Description: File Transfer');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        $this->writeCsvToHandle($out, $model, $userId, $filters);
        fclose($out);
        exit;
    }

    private function writeJsonToHandle($handle, $model, $userId, $filters, $scopeTitle, $summary, $mediaMap = [])
    {
        $meta = [
            'backup_version' => '3.3.0',
            'exported_at'    => date('c'),
            'exported_by'    => [
                'user_id' => intval($_SESSION['user_id'] ?? 0),
                'name'    => $_SESSION['name'] ?? '',
                'role'    => $_SESSION['role'] ?? ''
            ],
            'scope'          => $scopeTitle,
            'filters'        => $filters,
            'summary'        => $summary
        ];

        fwrite($handle, "{\n  \"meta\": " . json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ",\n  \"messages\": [\n");

        $lastId = 0;
        $first  = true;
        while (true) {
            $rows = $model->fetchMessagesChunk($userId, $filters, $lastId, 1000);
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

    private function streamJsonBackup($model, $userId, $filters, $scopeTitle, $filename)
    {
        $summary = $model->getSummaryStats($userId, $filters);

        header('Content-Description: File Transfer');
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        $this->writeJsonToHandle($out, $model, $userId, $filters, $scopeTitle, $summary);
        fclose($out);
        exit;
    }

    private function writeHtmlToHandle($handle, $model, $userId, $filters, $scopeTitle, $summary, $mediaMap = [])
    {
        $groups = $model->getConversationGroups($userId, $filters);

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
                $msgs = $model->fetchConversationMessagesChunk($userId, $devId, $contact, $filters, $lastId, 1000);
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

    private function streamHtmlBackup($model, $userId, $filters, $scopeTitle, $filename)
    {
        $summary = $model->getSummaryStats($userId, $filters);

        header('Content-Description: File Transfer');
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        $this->writeHtmlToHandle($out, $model, $userId, $filters, $scopeTitle, $summary, []);
        fclose($out);
        exit;
    }

    private function streamZipBackup($model, $userId, $filters, $scopeTitle, $zipFilename, $includeMedia = true)
    {
        $tmpDir = sys_get_temp_dir();
        $tmpZip = tempnam($tmpDir, 'wagtw_bak_');
        $tmpCsv = tempnam($tmpDir, 'wagtw_csv_');
        $tmpJson = tempnam($tmpDir, 'wagtw_jsn_');
        $tmpHtml = tempnam($tmpDir, 'wagtw_htm_');

        $cleanupFiles = [$tmpZip, $tmpCsv, $tmpJson, $tmpHtml];
        register_shutdown_function(function () use ($cleanupFiles) {
            foreach ($cleanupFiles as $f) {
                if ($f && is_file($f)) @unlink($f);
            }
        });

        $summary = $model->getSummaryStats($userId, $filters);

        // Kumpulkan daftar file media yang masih ada di disk (jika includeMedia = true)
        $mediaMap = []; // db media_path => path di dalam ZIP ('media/...')
        $mediaAbsMap = []; // path di dalam ZIP => real absolute path
        if ($includeMedia) {
            $lastId = 0;
            while (true) {
                $rows = $model->fetchMessagesChunk($userId, $filters, $lastId, 2000);
                if (empty($rows)) break;
                foreach ($rows as $r) {
                    $lastId = intval($r['id']);
                    $mp = trim((string)($r['media_path'] ?? ''));
                    if ($mp === '' || isset($mediaMap[$mp])) continue;

                    $real = $model->resolveSafeMediaFilePath($mp);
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

        // Tulis CSV, JSON, dan HTML ke file sementara
        $hCsv = fopen($tmpCsv, 'w');
        $this->writeCsvToHandle($hCsv, $model, $userId, $filters);
        fclose($hCsv);

        $hJson = fopen($tmpJson, 'w');
        $this->writeJsonToHandle($hJson, $model, $userId, $filters, $scopeTitle, $summary, $mediaMap);
        fclose($hJson);

        $hHtml = fopen($tmpHtml, 'w');
        $this->writeHtmlToHandle($hHtml, $model, $userId, $filters, $scopeTitle, $summary, $mediaMap);
        fclose($hHtml);

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            echo 'Gagal membuat arsip ZIP backup.';
            exit;
        }

        $readmeContent = "WAGTW Chat Backup Archive\n"
            . "=========================\n"
            . "Exported At   : " . date('Y-m-d H:i:s') . "\n"
            . "Exported By   : " . ($_SESSION['name'] ?? '-') . " (" . ($_SESSION['role'] ?? '-') . ")\n"
            . "Scope         : " . $scopeTitle . "\n"
            . "Total Messages: " . $summary['total_messages'] . "\n"
            . "Total Contacts: " . $summary['total_contacts'] . "\n"
            . "Media Files   : " . count($mediaAbsMap) . " (" . $summary['media_size_formatted'] . ")\n\n"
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

        header('Content-Description: File Transfer');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . filesize($tmpZip));
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        readfile($tmpZip);

        foreach ($cleanupFiles as $f) {
            if ($f && is_file($f)) @unlink($f);
        }
        exit;
    }
}
