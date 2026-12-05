<?php
/**
 * WAGTW - History WA Web Controller
 * Provides an authentic WhatsApp Web experience with live chat history, contact feeds, and instant replies.
 * 
 * Coding by cs.baguosps@gmail.com
 * Copyright (c) 2024-2026. All rights reserved.
 */

class Historywaweb extends Controller {

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . BASEURL . '/auth');
            exit;
        }
    }

    /**
     * Tampilan utama History WA Web
     */
    public function index()
    {
        $data['title'] = 'History WA Web - WAGTW';
        
        $model = $this->model('HistoryWaWeb_model');
        $userId = $this->getVisibleUserIdsString();
        
        $data['devices'] = $model->getDevices($userId);
        
        if (isset($_GET['ajax']) && $_GET['ajax'] == 'true') {
            $this->view('historywaweb/index', $data);
        } else {
            $this->view('templates/header', $data);
            $this->view('templates/sidebar', $data);
            $this->view('historywaweb/index', $data);
            $this->view('templates/footer');
        }
    }

    /**
     * AJAX: Ambil daftar percakapan (Chat list di panel kiri)
     */
    public function getConversations()
    {
        header('Content-Type: application/json');
        
        $model    = $this->model('HistoryWaWeb_model');
        $userId   = $this->getVisibleUserIdsString();
        $deviceId = intval($_GET['device_id'] ?? 0);
        $search   = trim($_GET['search'] ?? '');

        $rawList = $model->getConversations($userId, $deviceId, $search);
        $conversations = [];

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $avatarGradients = [
            'bg-gradient-to-tr from-emerald-500 to-teal-600',
            'bg-gradient-to-tr from-blue-500 to-cyan-600',
            'bg-gradient-to-tr from-indigo-500 to-purple-600',
            'bg-gradient-to-tr from-violet-500 to-fuchsia-600',
            'bg-gradient-to-tr from-amber-500 to-orange-600',
            'bg-gradient-to-tr from-rose-500 to-pink-600',
            'bg-gradient-to-tr from-teal-500 to-emerald-700'
        ];

        foreach ($rawList as $c) {
            $contact = trim($c['contact_phone']);
            if (empty($contact)) continue;

            // Format tanggal/jam (menyertakan detik jika hari ini atau jam:menit)
            $createdAt = $c['last_created_at'];
            $msgDate   = date('Y-m-d', strtotime($createdAt));
            if ($msgDate === $today) {
                $timeFormatted = date('H:i:s', strtotime($createdAt));
            } elseif ($msgDate === $yesterday) {
                $timeFormatted = 'Kemarin';
            } else {
                $timeFormatted = date('d/m/y', strtotime($createdAt));
            }

            // Warna Avatar unik konsisten berdasarkan nomor HP
            $hash = crc32($contact);
            $gradientIndex = abs($hash) % count($avatarGradients);
            $avatarColor = $avatarGradients[$gradientIndex];

            // Inisial avatar (2 digit terakhir nomor atau ikon)
            $cleanNum = preg_replace('/[^0-9]/', '', $contact);
            $avatarText = strlen($cleanNum) >= 2 ? substr($cleanNum, -2) : 'WA';

            // Format nomor kontak tampil
            $formattedPhone = $this->formatPhoneNumber($contact);

            // Preview teks pesan / media
            $msgText = $c['last_message'] ?? '';
            $msgType = $c['last_msg_type'] ?? 'text';
            if (empty(trim($msgText)) && !empty($c['last_media_path'])) {
                $mediaLabels = [
                    'image' => '📷 Foto',
                    'video' => '🎥 Video',
                    'audio' => '🎵 Audio',
                    'document' => '📄 File/Dokumen',
                    'sticker' => '🎭 Stiker'
                ];
                $msgText = $mediaLabels[$msgType] ?? '📎 Lampiran';
            }
            $msgPreview = mb_substr($msgText, 0, 48) . (mb_strlen($msgText) > 48 ? '...' : '');

            $conversations[] = [
                'device_id'       => (int)$c['device_id'],
                'device_name'     => $c['device_name'] ?: 'Device #' . $c['device_id'],
                'device_phone'    => $c['device_phone'] ?: '',
                'device_status'   => $c['device_status'] ?? 'disconnected',
                'contact_phone'   => $contact,
                'contact_display' => $formattedPhone,
                'avatar_color'    => $avatarColor,
                'avatar_text'     => $avatarText,
                'last_message'    => $msgPreview,
                'last_msg_type'   => $msgType,
                'last_media_path' => $c['last_media_path'] ?? null,
                'last_direction'  => $c['last_direction'],
                'last_status'     => $c['last_status'] ?? 'sent',
                'time_formatted'  => $timeFormatted,
                'raw_time'        => $createdAt,
                'unread_count'    => (int)$c['unread_count'],
                'total_messages'  => (int)$c['total_messages']
            ];
        }

        echo json_encode([
            'status' => 'success',
            'count'  => count($conversations),
            'data'   => $conversations
        ]);
    }

    /**
     * AJAX: Ambil histori pesan lengkap untuk suatu kontak (Panel kanan chat)
     */
    public function getMessages()
    {
        header('Content-Type: application/json');

        $model    = $this->model('HistoryWaWeb_model');
        $userId   = $this->getVisibleUserIdsString();
        $deviceId = intval($_GET['device_id'] ?? 0);
        $contact  = trim($_GET['contact'] ?? '');
        $afterId  = intval($_GET['after_id'] ?? 0);

        if (empty($contact)) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter contact wajib diisi!']);
            return;
        }

        // Tandai pesan sebagai sudah dibaca karena kontak sedang dibuka dan dilihat user
        $model->markAsRead($userId, $deviceId, $contact);

        $device = ($deviceId > 0) ? $model->getDeviceById($deviceId, $userId) : null;
        $rawMessages = $model->getMessages($userId, $deviceId, $contact, 200, $afterId);

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $formatted = [];
        foreach ($rawMessages as $m) {
            $created = $m['created_at'];
            $dateOnly = date('Y-m-d', strtotime($created));

            if ($dateOnly === $today) {
                $dateLabel = 'HARI INI';
            } elseif ($dateOnly === $yesterday) {
                $dateLabel = 'KEMARIN';
            } else {
                $dateLabel = strtoupper(date('d F Y', strtotime($created)));
            }

            $mediaPath = $m['media_path'] ?? null;
            $mediaUrl = null;
            $fileName = null;
            if (!empty($mediaPath)) {
                $cleanRel = ltrim(str_replace('\\', '/', $mediaPath), '/');
                $mediaUrl = BASEURL . '/' . $cleanRel;
                $fileName = basename($cleanRel);
            }

            $formatted[] = [
                'id'            => (int)$m['id'],
                'wa_msg_id'     => $m['wa_msg_id'] ?? null,
                'direction'     => $m['direction'], // 'in' atau 'out'
                'message'       => $m['message'] ?? '',
                'msg_type'      => $m['msg_type'] ?? 'text',
                'media_path'    => $mediaPath,
                'media_url'     => $mediaUrl,
                'file_name'     => $fileName,
                'status'        => $m['status'] ?? 'sent',
                'created_at'    => $created,
                'time'          => date('H:i:s', strtotime($created)),
                'date_key'      => $dateOnly,
                'date_label'    => $dateLabel,
                'from_phone'    => $m['from_phone'],
                'to_phone'      => $m['to_phone']
            ];
        }

        $aiStatus = ($deviceId > 0) ? $model->getContactAiStatus($deviceId, $contact) : null;

        echo json_encode([
            'status'          => 'success',
            'contact'         => $contact,
            'contact_display' => $this->formatPhoneNumber($contact),
            'device'          => [
                'id'     => $device['id'] ?? $deviceId,
                'name'   => $device['name'] ?? 'Device #' . $deviceId,
                'phone'  => $device['phone'] ?? '',
                'status' => $device['status'] ?? 'disconnected'
            ],
            'ai_status'       => $aiStatus,
            'messages'        => $formatted
        ]);
    }

    /**
     * AJAX: Kirim balasan atau pesan baru (teks + opsional foto/file) dari WhatsApp Web UI
     */
    public function sendMessage()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $deviceId = intval($_POST['device_id'] ?? 0);
        $contact  = trim($_POST['contact'] ?? '');
        $message  = trim($_POST['message'] ?? '');

        $hasMediaUpload = (!empty($_FILES['media']['name']) && isset($_FILES['media']['error']) && $_FILES['media']['error'] === UPLOAD_ERR_OK);

        if (!$deviceId || empty($contact) || (empty($message) && !$hasMediaUpload)) {
            echo json_encode(['status' => 'error', 'message' => 'Device, nomor kontak tujuan, dan pesan/file wajib diisi!']);
            return;
        }

        $cleanTo = $this->normalizeContactPhone($contact);

        if (empty($cleanTo) || strlen(preg_replace('/[^0-9]/', '', $cleanTo)) < 8) {
            echo json_encode(['status' => 'error', 'message' => 'Nomor WhatsApp tujuan tidak valid!']);
            return;
        }

        $userId = $this->getVisibleUserIdsString();
        $device = $this->model('HistoryWaWeb_model')->getDeviceById($deviceId, $userId);

        if (!$device) {
            echo json_encode(['status' => 'error', 'message' => 'Device WhatsApp tidak ditemukan!']);
            return;
        }

        if (empty($device['session_id'])) {
            echo json_encode(['status' => 'error', 'message' => 'Session WhatsApp pada device ini tidak valid!']);
            return;
        }

        // Tangani upload foto / dokumen jika dilampirkan
        $mediaPath = null;
        $origFileName = null;
        $mimeType = null;

        if ($hasMediaUpload) {
            $file = $_FILES['media'];
            $maxBytes = 20 * 1024 * 1024; // Maksimal 20 MB
            if ($file['size'] > $maxBytes) {
                echo json_encode(['status' => 'error', 'message' => 'Ukuran file melebihi batas maksimal 20 MB.']);
                return;
            }

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $blockedExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'pl', 'py', 'jsp', 'asp', 'sh', 'cgi', 'exe', 'bat', 'cmd', 'js', 'htm', 'html'];
            if (empty($ext) || in_array($ext, $blockedExts, true)) {
                echo json_encode(['status' => 'error', 'message' => 'Format file .' . htmlspecialchars($ext) . ' tidak diizinkan demi keamanan.']);
                return;
            }

            $ym = date('Y-m');
            $relDir = 'uploads/waweb/' . $ym;
            $absDir = dirname(__DIR__, 2) . '/public/' . $relDir;
            if (!is_dir($absDir)) {
                mkdir($absDir, 0777, true);
            }

            $origFileName = basename($file['name']);
            $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($origFileName, PATHINFO_FILENAME));
            $safeBase = substr($safeBase, 0, 40) ?: 'file';
            $storedName = time() . '_' . uniqid() . '_' . $safeBase . '.' . $ext;
            $targetFile = $absDir . '/' . $storedName;

            if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
                echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file lampiran ke server.']);
                return;
            }

            $mediaPath = $relDir . '/' . $storedName;
            $mimeType = !empty($file['type']) ? $file['type'] : (function_exists('mime_content_type') ? mime_content_type($targetFile) : 'application/octet-stream');
        }

        // Panggil Node.js engine Baileys untuk mengirim pesan (teks + media jika ada)
        // isHumanAdmin: true memastikan balasan manual dari Web UI langsung menonaktifkan sementara Bot AI
        $payload = [
            'sessionId'    => $device['session_id'],
            'to'           => $cleanTo,
            'message'      => $message,
            'isHumanAdmin' => true,
        ];
        if ($mediaPath) {
            $payload['mediaPath'] = $mediaPath;
            $payload['fileName']  = $origFileName;
            $payload['mimeType']  = $mimeType;
        }

        $nodeResult = $this->callNode('POST', '/api/send', $payload);

        if ($nodeResult === null) {
            echo json_encode(['status' => 'error', 'message' => 'WhatsApp Gateway Engine offline atau tidak merespon.']);
            return;
        }

        if (isset($nodeResult['status']) && $nodeResult['status'] === 'success') {
            $aiStatus = $this->model('HistoryWaWeb_model')->getContactAiStatus($deviceId, $cleanTo);
            echo json_encode([
                'status'     => 'success',
                'message'    => 'Pesan berhasil terkirim!',
                'contact'    => $cleanTo,
                'media_path' => $mediaPath,
                'media_url'  => $mediaPath ? (BASEURL . '/' . $mediaPath) : null,
                'ai_status'  => $aiStatus,
                'data'       => $nodeResult
            ]);
        } else {
            $errMsg = $nodeResult['message'] ?? 'Gagal mengirim pesan melalui WhatsApp Gateway.';
            echo json_encode(['status' => 'error', 'message' => $errMsg]);
        }
    }

    /**
     * AJAX: Tandai semua pesan masuk sebagai telah dibaca
     */
    public function markAllAsRead()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $userId   = $this->getVisibleUserIdsString();
        $deviceId = intval($_POST['device_id'] ?? 0);

        $affected = $this->model('HistoryWaWeb_model')->markAllAsRead($userId, $deviceId);

        echo json_encode([
            'status'   => 'success',
            'message'  => 'Semua pesan berhasil ditandai sebagai telah dibaca!',
            'affected' => $affected
        ]);
    }

    /**
     * AJAX: Hapus seluruh riwayat percakapan dengan kontak tertentu
     */
    public function deleteConversation()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $deviceId = intval($_POST['device_id'] ?? 0);
        $contact  = trim($_POST['contact'] ?? '');
        $userId   = $this->getVisibleUserIdsString();

        if (!$deviceId || empty($contact)) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter tidak valid!']);
            return;
        }

        $deleted = $this->model('HistoryWaWeb_model')->deleteConversation($userId, $deviceId, $contact);
        if ($deleted > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Percakapan berhasil dihapus!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Percakapan tidak ditemukan atau sudah dihapus.']);
        }
    }

    /**
     * AJAX: Hapus satu pesan spesifik
     */
    public function deleteMessage()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $id     = intval($_POST['id'] ?? 0);
        $userId = $this->getVisibleUserIdsString();

        if (!$id) {
            echo json_encode(['status' => 'error', 'message' => 'ID pesan tidak valid!']);
            return;
        }

        $deleted = $this->model('HistoryWaWeb_model')->deleteMessage($id, $userId);
        if ($deleted > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Pesan berhasil dihapus!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus pesan.']);
        }
    }

    /**
     * AJAX: Hidupkan atau matikan Bot AI secara manual untuk kontak tertentu dari chat History WA Web
     */
    public function toggleContactAi()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $deviceId = intval($_POST['device_id'] ?? 0);
        $contact  = trim($_POST['contact'] ?? '');
        $action   = strtolower(trim($_POST['action'] ?? ''));

        if (!$deviceId || empty($contact) || !in_array($action, ['on', 'off'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter device_id, contact, dan action (on/off) wajib diisi!']);
            return;
        }

        $userId = $this->getVisibleUserIdsString();
        $model  = $this->model('HistoryWaWeb_model');
        $device = $model->getDeviceById($deviceId, $userId);
        if (!$device) {
            echo json_encode(['status' => 'error', 'message' => 'Device WhatsApp tidak ditemukan atau akses ditolak!']);
            return;
        }

        $cleanPhone = $this->normalizeContactPhone($contact);
        $nodePhone  = preg_replace('/[^0-9]/', '', $cleanPhone) ?: $cleanPhone;
        $endpoint   = ($action === 'on') ? '/api/ai/unmute' : '/api/ai/mute';

        $nodeResult = $this->callNode('POST', $endpoint, [
            'deviceId' => $deviceId,
            'phone'    => $nodePhone,
            'reason'   => 'admin_talking'
        ]);

        if ($nodeResult === null) {
            echo json_encode(['status' => 'error', 'message' => 'WhatsApp Gateway Engine offline atau tidak merespon.']);
            return;
        }

        if (($nodeResult['status'] ?? '') !== 'success') {
            echo json_encode(['status' => 'error', 'message' => $nodeResult['message'] ?? 'Gagal mengubah status AI kontak.']);
            return;
        }

        $aiStatus = $model->getContactAiStatus($deviceId, $cleanPhone);
        echo json_encode([
            'status'       => 'success',
            'message'      => $action === 'on'
                ? 'Bot AI berhasil diaktifkan kembali untuk kontak ini.'
                : 'Bot AI berhasil dimatikan sementara untuk kontak ini.',
            'ai_status'    => $aiStatus,
            'auto_replied' => !empty($nodeResult['autoReplied'])
        ]);
    }

    /**
     * Normalisasi nomor Indonesia (08xx / 8xx -> 628xx) kecuali ID grup lama berformat strip
     */
    private function normalizeContactPhone($contact)
    {
        if (strpos($contact, '-') !== false) {
            return $contact;
        }
        $digits = preg_replace('/[^0-9]/', '', $contact);
        if (substr($digits, 0, 1) === '0') {
            return '62' . substr($digits, 1);
        }
        if (substr($digits, 0, 1) === '8' && strlen($digits) >= 9) {
            return '62' . $digits;
        }
        return $digits;
    }

    /**
     * Helper pemformat nomor telepon agar nyaman dibaca ala WhatsApp
     */
    private function formatPhoneNumber($phone)
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (substr($digits, 0, 2) === '62') {
            return '+62 ' . substr($digits, 2, 3) . '-' . substr($digits, 5, 4) . '-' . substr($digits, 9);
        }
        return '+' . $digits;
    }
}
