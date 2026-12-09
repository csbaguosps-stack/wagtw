<?php
/**
 * WAGTW - Backup Chat Controller
 * Dedicated chat & media backup center restricted exclusively to Super Admin and Admin roles,
 * supporting manual downloads plus daily auto-backups with 7-day automatic retention cleanup.
 *
 * Coding by cs.baguosps@gmail.com
 * Copyright (c) 2024-2026. All rights reserved.
 */

class Backup extends Controller {

    public function __construct()
    {
        // Izinkan endpoint publik backup/cron dipanggil oleh cPanel Cron Job atau Node.js scheduler
        $reqUrl = strtolower(trim($_GET['url'] ?? '', '/'));
        if ($reqUrl === 'backup/cron') {
            return;
        }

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
        $curUid = intval($_SESSION['user_id'] ?? 0);

        $data['title']         = 'Backup Chat - WAGTW';
        $data['role']          = $role;
        $data['devices']       = $model->getDevicesWithChatStats($userId);
        $data['all_summary']   = $model->getSummaryStats($userId, []);
        $data['zip_supported'] = class_exists('ZipArchive');
        $data['auto_config']   = $model->getAutoBackupConfig($curUid);
        $data['auto_files']    = $model->getAutoBackupFiles($curUid);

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
     * Download file backup chat manual (ZIP lengkap / HTML / JSON / CSV)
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
        if ($format === 'zip' && !class_exists('ZipArchive')) {
            $format = 'json';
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
        $filename  = "Backup_Chat_{$deviceLabel}_{$dateStamp}.{$format}";
        $exportedBy = [
            'user_id' => intval($_SESSION['user_id'] ?? 0),
            'name'    => $_SESSION['name'] ?? '',
            'role'    => $_SESSION['role'] ?? ''
        ];

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if ($format === 'zip') {
            $tmpZip = tempnam(sys_get_temp_dir(), 'wagtw_dl_');
            register_shutdown_function(function () use ($tmpZip) {
                if ($tmpZip && is_file($tmpZip)) @unlink($tmpZip);
            });

            if (!$model->buildZipArchiveToFile($tmpZip, $userId, $filters, $scopeTitle, $includeMedia, $exportedBy)) {
                http_response_code(500);
                echo 'Gagal membuat arsip ZIP backup.';
                exit;
            }

            $this->streamFileDownload($tmpZip, $filename, 'application/zip', true);
            return;
        }

        $contentTypes = [
            'csv'  => 'text/csv; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'html' => 'text/html; charset=utf-8',
        ];
        header('Content-Description: File Transfer');
        header('Content-Type: ' . ($contentTypes[$format] ?? 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        $summary = $model->getSummaryStats($userId, $filters);
        if ($format === 'csv') {
            $model->writeCsvToHandle($out, $userId, $filters);
        } elseif ($format === 'html') {
            $model->writeHtmlToHandle($out, $userId, $filters, $scopeTitle, $summary, []);
        } else {
            $model->writeJsonToHandle($out, $userId, $filters, $scopeTitle, $summary, $exportedBy, []);
        }
        fclose($out);
        exit;
    }

    /**
     * AJAX: Simpan pengaturan Backup Otomatis Harian (1x/hari, berlaku 7 hari)
     */
    public function saveAutoConfig()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $curUid = intval($_SESSION['user_id'] ?? 0);
        $model  = $this->model('Backup_model');

        $cfg = $model->saveAutoBackupConfig($curUid, [
            'enabled'       => !empty($_POST['enabled']) && $_POST['enabled'] !== '0' && $_POST['enabled'] !== 'false',
            'mode'          => $_POST['mode'] ?? 'all',
            'format'        => $_POST['format'] ?? 'zip',
            'include_media' => !isset($_POST['include_media']) || ($_POST['include_media'] !== '0' && $_POST['include_media'] !== 'false'),
        ]);

        echo json_encode([
            'status'  => 'success',
            'message' => 'Pengaturan Backup Otomatis Harian (retensi 7 hari) berhasil disimpan.',
            'config'  => $cfg
        ]);
    }

    /**
     * AJAX: Jalankan Backup Otomatis sekarang juga (sekaligus bersihkan arsip > 7 hari)
     */
    public function runAutoNow()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        @set_time_limit(0);
        $curUid = intval($_SESSION['user_id'] ?? 0);
        $model  = $this->model('Backup_model');
        $result = $model->runScheduledAutoBackup(true, $curUid);
        $files  = $model->getAutoBackupFiles($curUid);

        $msg = $result['created'] > 0
            ? "Auto backup selesai: {$result['created']} arsip baru dibuat (berlaku 7 hari)."
            : 'Tidak ada pesan chat untuk di-backup pada scope akun ini.';
        if (($result['deleted_expired'] ?? 0) > 0) {
            $msg .= " {$result['deleted_expired']} file kadaluarsa (>7 hari) dihapus.";
        }

        echo json_encode([
            'status'  => 'success',
            'message' => $msg,
            'result'  => $result,
            'files'   => $files
        ]);
    }

    /**
     * Download salah satu arsip auto-backup milik akun login saat ini
     */
    public function downloadAuto()
    {
        $curUid   = intval($_SESSION['user_id'] ?? 0);
        $filename = trim((string)($_GET['file'] ?? ''));
        $model    = $this->model('Backup_model');

        $filePath = $model->resolveUserAutoBackupFile($curUid, $filename);
        if ($filePath === null) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'File backup tidak ditemukan, sudah melewati batas 7 hari, atau akses ditolak.';
            return;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $contentTypes = [
            'zip'  => 'application/zip',
            'html' => 'text/html; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'csv'  => 'text/csv; charset=utf-8',
        ];

        $this->streamFileDownload($filePath, basename($filePath), $contentTypes[$ext] ?? 'application/octet-stream', false);
    }

    /**
     * AJAX: Hapus manual file arsip auto-backup sebelum 7 hari
     */
    public function deleteAuto()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $curUid   = intval($_SESSION['user_id'] ?? 0);
        $filename = trim((string)($_POST['file'] ?? ''));
        $model    = $this->model('Backup_model');

        $filePath = $model->resolveUserAutoBackupFile($curUid, $filename);
        if ($filePath === null) {
            echo json_encode(['status' => 'error', 'message' => 'File backup tidak ditemukan.']);
            return;
        }

        if (@unlink($filePath)) {
            $files = $model->getAutoBackupFiles($curUid);
            echo json_encode([
                'status'  => 'success',
                'message' => 'File arsip backup berhasil dihapus.',
                'files'   => $files
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus file arsip backup.']);
        }
    }

    /**
     * AJAX: Analisa isi file backup (.zip / .json / .csv) untuk pemetaan device sebelum restore
     */
    public function inspectRestore()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        @set_time_limit(0);
        $curUid = intval($_SESSION['user_id'] ?? 0);
        $userId = $this->getVisibleUserIdsString();
        $model  = $this->model('Backup_model');

        $src = $this->resolveRestoreSourceFromRequest($model, $curUid);
        if (!$src['ok']) {
            echo json_encode(['status' => 'error', 'message' => $src['message']]);
            return;
        }

        $info = $model->inspectBackupFile($src['path'], $src['ext'], $userId);
        if (empty($info['ok'])) {
            echo json_encode(['status' => 'error', 'message' => $info['message'] ?? 'Gagal menganalisa file backup.']);
            return;
        }

        echo json_encode([
            'status' => 'success',
            'data'   => $info
        ]);
    }

    /**
     * AJAX: Jalankan restore chat (& media ZIP) sesuai target device yang dipilih
     */
    public function executeRestore()
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        @set_time_limit(0);
        $curUid = intval($_SESSION['user_id'] ?? 0);
        $userId = $this->getVisibleUserIdsString();
        $model  = $this->model('Backup_model');

        $src = $this->resolveRestoreSourceFromRequest($model, $curUid);
        if (!$src['ok']) {
            echo json_encode(['status' => 'error', 'message' => $src['message']]);
            return;
        }

        $options = [
            'source_key'      => trim((string)($_POST['source_key'] ?? 'all')),
            'target_device_id'=> intval($_POST['target_device_id'] ?? 0),
            'skip_duplicates' => !isset($_POST['skip_duplicates']) || ($_POST['skip_duplicates'] !== '0' && $_POST['skip_duplicates'] !== 'false'),
            'restore_media'   => !isset($_POST['restore_media']) || ($_POST['restore_media'] !== '0' && $_POST['restore_media'] !== 'false'),
        ];

        $result = $model->executeRestoreFromFile($src['path'], $src['ext'], $userId, $options);
        if (empty($result['ok'])) {
            echo json_encode(['status' => 'error', 'message' => $result['message'] ?? 'Proses restore gagal.']);
            return;
        }

        $msg = "Restore selesai: {$result['inserted']} pesan dipulihkan";
        if (($result['updated'] ?? 0) > 0) $msg .= ", {$result['updated']} diperbarui";
        if (($result['skipped_duplicates'] ?? 0) > 0) $msg .= ", {$result['skipped_duplicates']} duplikat dilewati";
        if (($result['skipped_unmatched_device'] ?? 0) > 0) $msg .= ", {$result['skipped_unmatched_device']} dilewati (device belum cocok)";
        if (($result['restored_media_files'] ?? 0) > 0) $msg .= ", {$result['restored_media_files']} file media dipulihkan";
        $msg .= '.';

        echo json_encode([
            'status'  => 'success',
            'message' => $msg,
            'data'    => $result
        ]);
    }

    private function resolveRestoreSourceFromRequest($model, $curUid)
    {
        $autoFile = trim((string)($_POST['auto_file'] ?? ''));
        if ($autoFile !== '') {
            $path = $model->resolveUserAutoBackupFile($curUid, $autoFile);
            if ($path === null) {
                return ['ok' => false, 'message' => 'Arsip auto-backup tidak ditemukan atau sudah kedaluwarsa.'];
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($ext, ['zip', 'json', 'csv'], true)) {
                return ['ok' => false, 'message' => 'Format arsip HTML hanya untuk dibaca offline. Gunakan file .zip, .json, atau .csv untuk restore.'];
            }
            return ['ok' => true, 'path' => $path, 'ext' => $ext];
        }

        if (empty($_FILES['backup_file']['name']) || !isset($_FILES['backup_file']['tmp_name'])) {
            return ['ok' => false, 'message' => 'Silakan pilih file backup (.zip, .json, .csv) atau arsip auto-backup terlebih dahulu.'];
        }

        if (($_FILES['backup_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Upload file backup gagal (kode error: ' . intval($_FILES['backup_file']['error']) . ').'];
        }

        $ext = strtolower(pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['zip', 'json', 'csv'], true)) {
            return ['ok' => false, 'message' => 'Format file restore harus berupa .zip, .json, atau .csv.'];
        }

        return [
            'ok'   => true,
            'path' => $_FILES['backup_file']['tmp_name'],
            'ext'  => $ext,
        ];
    }

    /**
     * Cron Endpoint Publik (tanpa login): menjalankan backup harian 1x/hari & hapus file > 7 hari
     * URL: https://domain/public/backup/cron
     */
    public function cron()
    {
        @ignore_user_abort(true);
        @set_time_limit(0);
        header('Content-Type: application/json');

        $model  = $this->model('Backup_model');
        $result = $model->runScheduledAutoBackupIfDue();
        echo json_encode($result);
    }

    private function streamFileDownload($filePath, $downloadName, $contentType, $deleteAfter = false)
    {
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        readfile($filePath);
        if ($deleteAfter && is_file($filePath)) {
            @unlink($filePath);
        }
        exit;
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
}
