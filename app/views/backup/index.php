<?php
    $role        = $data['role'] ?? 'admin';
    $devices     = $data['devices'] ?? [];
    $allSummary  = $data['all_summary'] ?? [];
    $zipSupport  = !empty($data['zip_supported']);
    $isSuper     = ($role === 'super_admin');
?>

<div class="space-y-6 pb-8">
    <!-- Header Banner -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg sm:text-xl font-bold text-gray-800">Backup Riwayat Chat WhatsApp</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= $isSuper ? 'bg-red-50 text-red-600 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                        <?= $isSuper ? 'Super Admin Access' : 'Admin Access' ?>
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 mt-1">
                    Unduh arsip percakapan lengkap per device atau seluruh device sekaligus<?= $isSuper ? ' (lintas seluruh akun user).' : ' (dalam lingkup akun Admin Anda).' ?>
                </p>
            </div>
        </div>

        <button type="button" id="btn-quick-backup-all" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs sm:text-sm font-bold transition shadow-sm flex items-center justify-center gap-2 shrink-0 cursor-pointer active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            <span>Backup Semua Device (<?= $zipSupport ? 'ZIP' : 'JSON' ?>)</span>
        </button>
    </div>

    <!-- Live Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Pesan</p>
            <p id="stat-total-messages" class="text-xl sm:text-2xl font-extrabold text-gray-800 mt-1"><?= number_format($allSummary['total_messages'] ?? 0) ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5">Sesuai filter aktif</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Kontak / Chat</p>
            <p id="stat-total-contacts" class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-1"><?= number_format($allSummary['total_contacts'] ?? 0) ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5">Percakapan unik</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">File Media WA Web</p>
            <p id="stat-total-media" class="text-xl sm:text-2xl font-extrabold text-blue-600 mt-1"><?= number_format($allSummary['total_media_files'] ?? 0) ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5">Foto, video, audio & dokumen</p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-xs">
            <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Estimasi Ukuran Media</p>
            <p id="stat-media-size" class="text-xl sm:text-2xl font-extrabold text-amber-600 mt-1"><?= htmlspecialchars($allSummary['media_size_formatted'] ?? '0 B') ?></p>
            <p class="text-[11px] text-gray-500 mt-0.5">Tersimpan di server</p>
        </div>
    </div>

    <!-- Backup Configuration Form -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-gray-800">Konfigurasi Backup Custom</h3>
                <p class="text-xs text-gray-500">Pilih target device, rentang tanggal, dan format file backup yang diinginkan.</p>
            </div>
            <button type="button" id="btn-reset-backup-filter" class="text-xs font-semibold text-gray-500 hover:text-emerald-600 transition cursor-pointer">
                Reset Filter
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Target Device -->
            <div>
                <label for="backup-device-id" class="block text-xs font-bold text-gray-700 mb-1.5">Target Device</label>
                <select id="backup-device-id" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition">
                    <option value="0">Semua Device (<?= count($devices) ?> Device)</option>
                    <?php foreach ($devices as $dev): ?>
                        <option value="<?= intval($dev['id']) ?>">
                            <?= htmlspecialchars($dev['name'] ?: ('Device #' . $dev['id'])) ?>
                            <?= !empty($dev['phone']) ? ' (+' . htmlspecialchars($dev['phone']) . ')' : '' ?>
                            — <?= number_format($dev['total_messages']) ?> chat
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Dari Tanggal -->
            <div>
                <label for="backup-start-date" class="block text-xs font-bold text-gray-700 mb-1.5">Dari Tanggal (Opsional)</label>
                <input type="date" id="backup-start-date" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition">
            </div>

            <!-- Sampai Tanggal -->
            <div>
                <label for="backup-end-date" class="block text-xs font-bold text-gray-700 mb-1.5">Sampai Tanggal (Opsional)</label>
                <input type="date" id="backup-end-date" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition">
            </div>

            <!-- Arah Pesan -->
            <div>
                <label for="backup-direction" class="block text-xs font-bold text-gray-700 mb-1.5">Arah Pesan</label>
                <select id="backup-direction" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 font-medium focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition">
                    <option value="all">Semua (Masuk & Keluar)</option>
                    <option value="in">Hanya Pesan Masuk</option>
                    <option value="out">Hanya Pesan Keluar</option>
                </select>
            </div>
        </div>

        <!-- Format Output -->
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-2">Pilih Format File Backup</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" id="backup-format-group">
                <?php if ($zipSupport): ?>
                <label class="backup-fmt-card relative flex items-start gap-3 p-3.5 rounded-2xl border border-emerald-500 bg-emerald-50/40 cursor-pointer transition ring-1 ring-emerald-500">
                    <input type="radio" name="backup_format" value="zip" checked class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-gray-900">ZIP Lengkap</span>
                            <span class="px-1.5 py-0.5 text-[9px] font-bold bg-emerald-600 text-white rounded uppercase">Rekomendasi</span>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">HTML Viewer + JSON + CSV + folder media foto/file.</p>
                    </div>
                </label>
                <?php endif; ?>

                <label class="backup-fmt-card relative flex items-start gap-3 p-3.5 rounded-2xl border <?= !$zipSupport ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-500' : 'border-gray-200 hover:border-gray-300' ?> cursor-pointer transition">
                    <input type="radio" name="backup_format" value="html" <?= !$zipSupport ? 'checked' : '' ?> class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="text-xs font-bold text-gray-900 block">HTML Offline Viewer</span>
                        <p class="text-[11px] text-gray-500 mt-0.5">1 file arsip bergaya WhatsApp siap baca di browser.</p>
                    </div>
                </label>

                <label class="backup-fmt-card relative flex items-start gap-3 p-3.5 rounded-2xl border border-gray-200 hover:border-gray-300 cursor-pointer transition">
                    <input type="radio" name="backup_format" value="json" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="text-xs font-bold text-gray-900 block">JSON Terstruktur</span>
                        <p class="text-[11px] text-gray-500 mt-0.5">Data mentah lengkap beserta metadata untuk integrasi.</p>
                    </div>
                </label>

                <label class="backup-fmt-card relative flex items-start gap-3 p-3.5 rounded-2xl border border-gray-200 hover:border-gray-300 cursor-pointer transition">
                    <input type="radio" name="backup_format" value="csv" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="text-xs font-bold text-gray-900 block">CSV (Excel)</span>
                        <p class="text-[11px] text-gray-500 mt-0.5">Tabel seluruh pesan tanpa batas 10.000 baris.</p>
                    </div>
                </label>
            </div>
        </div>

        <!-- Opsi Media + Submit Button -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-100">
            <label id="wrap-include-media" class="inline-flex items-center gap-2 text-xs text-gray-700 font-medium cursor-pointer <?= !$zipSupport ? 'hidden' : '' ?>">
                <input type="checkbox" id="backup-include-media" checked class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                <span>Sertakan file media (foto, video, audio, dokumen) ke dalam arsip ZIP</span>
            </label>

            <button type="button" id="btn-download-backup" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs sm:text-sm font-bold transition shadow-sm flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Download Backup Sekarang</span>
            </button>
        </div>
    </div>

    <!-- Per-Device Quick Backup Table -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-800">Backup Cepat Per Device</h3>
                <p class="text-xs text-gray-500">Statistik pesan dan kapasitas media masing-masing device yang dapat Anda backup secara individual.</p>
            </div>
            <span class="text-xs font-semibold text-gray-500"><?= count($devices) ?> Device tersedia</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Device</th>
                        <?php if ($isSuper): ?>
                        <th class="py-3 px-4">Pemilik</th>
                        <?php endif; ?>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Total Pesan</th>
                        <th class="py-3 px-4 text-right">Kontak</th>
                        <th class="py-3 px-4 text-right">Media (Ukuran)</th>
                        <th class="py-3 px-4">Chat Terakhir</th>
                        <th class="py-3 px-4 text-right">Aksi Backup</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                    <?php if (empty($devices)): ?>
                    <tr>
                        <td colspan="<?= $isSuper ? 8 : 7 ?>" class="py-10 text-center text-gray-400 text-xs">
                            Belum ada device WhatsApp dalam scope akun Anda.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($devices as $dev): ?>
                        <?php
                            $isConn = ($dev['status'] ?? '') === 'connected';
                            $devId  = intval($dev['id']);
                        ?>
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-800"><?= htmlspecialchars($dev['name'] ?: ('Device #' . $devId)) ?></div>
                                <div class="text-xs text-gray-500 font-mono"><?= !empty($dev['phone']) ? '+' . htmlspecialchars($dev['phone']) : 'Belum terhubung' ?></div>
                            </td>
                            <?php if ($isSuper): ?>
                            <td class="py-3.5 px-4 text-xs text-gray-600">
                                <?= htmlspecialchars($dev['owner_name'] ?: ($dev['owner_username'] ?? '-')) ?>
                            </td>
                            <?php endif; ?>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isConn ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $isConn ? 'bg-emerald-500' : 'bg-gray-400' ?>"></span>
                                    <?= $isConn ? 'Terhubung' : 'Terputus' ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-gray-800"><?= number_format($dev['total_messages']) ?></td>
                            <td class="py-3.5 px-4 text-right text-gray-700"><?= number_format($dev['total_contacts']) ?></td>
                            <td class="py-3.5 px-4 text-right">
                                <span class="font-semibold text-gray-800"><?= number_format($dev['total_media_files']) ?></span>
                                <span class="text-xs text-gray-400">(<?= htmlspecialchars($dev['media_size_formatted']) ?>)</span>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-500 whitespace-nowrap">
                                <?= !empty($dev['last_message_at']) ? htmlspecialchars($dev['last_message_at']) : '-' ?>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <?php if ($zipSupport): ?>
                                    <button type="button" onclick="window.quickDownloadBackup(<?= $devId ?>, 'zip')" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition cursor-pointer" title="Download backup ZIP lengkap untuk device ini">
                                        ZIP
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" onclick="window.quickDownloadBackup(<?= $devId ?>, 'html')" class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold transition cursor-pointer" title="Download viewer HTML offline">
                                        HTML
                                    </button>
                                    <button type="button" onclick="window.quickDownloadBackup(<?= $devId ?>, 'csv')" class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-200 rounded-lg text-[11px] font-bold transition cursor-pointer" title="Download tabel CSV">
                                        CSV
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const zipSupported = <?= $zipSupport ? 'true' : 'false' ?>;

    function getSelectedFormat() {
        return $('input[name="backup_format"]:checked').val() || (zipSupported ? 'zip' : 'html');
    }

    function updateFormatCardsUI() {
        const fmt = getSelectedFormat();
        $('.backup-fmt-card').each(function() {
            const radio = $(this).find('input[name="backup_format"]');
            if (radio.is(':checked')) {
                $(this).removeClass('border-gray-200').addClass('border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-500');
            } else {
                $(this).removeClass('border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-500').addClass('border-gray-200');
            }
        });
        if (fmt === 'zip' && zipSupported) {
            $('#wrap-include-media').removeClass('hidden');
        } else {
            $('#wrap-include-media').addClass('hidden');
        }
    }

    function refreshBackupPreview() {
        const deviceId  = $('#backup-device-id').val() || 0;
        const startDate = $('#backup-start-date').val() || '';
        const endDate   = $('#backup-end-date').val() || '';
        const direction = $('#backup-direction').val() || 'all';

        $.ajax({
            url: BASEURL + '/backup/preview',
            type: 'GET',
            data: {
                device_id: deviceId,
                start_date: startDate,
                end_date: endDate,
                direction: direction
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success' && res.data) {
                    const d = res.data;
                    $('#stat-total-messages').text(Number(d.total_messages || 0).toLocaleString('id-ID'));
                    $('#stat-total-contacts').text(Number(d.total_contacts || 0).toLocaleString('id-ID'));
                    $('#stat-total-media').text(Number(d.total_media_files || 0).toLocaleString('id-ID'));
                    $('#stat-media-size').text(d.media_size_formatted || '0 B');
                }
            }
        });
    }

    function triggerBackupDownload(params) {
        const qs = new URLSearchParams(params).toString();
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: 'Menyiapkan file backup chat...',
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true
        });
        window.location.href = BASEURL + '/backup/download?' + qs;
    }

    window.quickDownloadBackup = function(deviceId, format) {
        triggerBackupDownload({
            device_id: deviceId || 0,
            format: format || (zipSupported ? 'zip' : 'html'),
            include_media: '1'
        });
    };

    $('input[name="backup_format"]').on('change', updateFormatCardsUI);
    $('#backup-device-id, #backup-start-date, #backup-end-date, #backup-direction').on('change', refreshBackupPreview);

    $('#btn-reset-backup-filter').on('click', function() {
        $('#backup-device-id').val('0');
        $('#backup-start-date').val('');
        $('#backup-end-date').val('');
        $('#backup-direction').val('all');
        refreshBackupPreview();
    });

    $('#btn-download-backup').on('click', function() {
        const startDate = $('#backup-start-date').val() || '';
        const endDate   = $('#backup-end-date').val() || '';
        if (startDate && endDate && startDate > endDate) {
            Swal.fire({ icon: 'warning', title: 'Rentang Tanggal Tidak Valid', text: 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.' });
            return;
        }

        triggerBackupDownload({
            device_id: $('#backup-device-id').val() || 0,
            start_date: startDate,
            end_date: endDate,
            direction: $('#backup-direction').val() || 'all',
            format: getSelectedFormat(),
            include_media: $('#backup-include-media').is(':checked') ? '1' : '0'
        });
    });

    $('#btn-quick-backup-all').on('click', function() {
        triggerBackupDownload({
            device_id: 0,
            format: zipSupported ? 'zip' : 'json',
            include_media: '1'
        });
    });

    updateFormatCardsUI();
})();
</script>
