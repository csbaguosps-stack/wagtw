<?php
    $role        = $data['role'] ?? 'admin';
    $devices     = $data['devices'] ?? [];
    $allSummary  = $data['all_summary'] ?? [];
    $zipSupport  = !empty($data['zip_supported']);
    $isSuper     = ($role === 'super_admin');
    $autoConfig  = $data['auto_config'] ?? [];
    $autoFiles   = $data['auto_files'] ?? [];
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

    <!-- Backup Otomatis Harian (1x/Hari • Retensi 7 Hari) -->
    <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-bold text-gray-800">Backup Otomatis Harian (Retensi 7 Hari)</h3>
                    <span id="auto-backup-status-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= !empty($autoConfig['enabled']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200' ?>">
                        <?= !empty($autoConfig['enabled']) ? 'Aktif • Setiap 1 Hari' : 'Nonaktif' ?>
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    Sistem otomatis membuat arsip backup <strong>1 kali setiap hari</strong> dan <strong>menghapus otomatis</strong> file yang usianya sudah melewati <strong>7 hari</strong>.
                </p>
            </div>

            <button type="button" id="btn-run-auto-now" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center justify-center gap-1.5 shrink-0 cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Jalankan Backup Otomatis Sekarang</span>
            </button>
        </div>

        <!-- Auto Backup Settings Bar -->
        <div class="p-5 sm:p-6 bg-gray-50/50 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Status Auto Backup</label>
                <label class="flex items-center gap-2.5 px-3 py-2 bg-white border border-gray-200 rounded-xl cursor-pointer text-xs font-semibold text-gray-800">
                    <input type="checkbox" id="auto-backup-enabled" <?= !empty($autoConfig['enabled']) ? 'checked' : '' ?> class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Aktif (1x / 24 Jam)</span>
                </label>
            </div>

            <div>
                <label for="auto-backup-mode" class="block text-[11px] font-bold text-gray-600 mb-1">Mode Penyimpanan</label>
                <select id="auto-backup-mode" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium text-gray-800 outline-none focus:border-emerald-500">
                    <option value="all" <?= ($autoConfig['mode'] ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Device (1 Arsip)</option>
                    <option value="per_device" <?= ($autoConfig['mode'] ?? '') === 'per_device' ? 'selected' : '' ?>>Per Device (File Terpisah)</option>
                </select>
            </div>

            <div>
                <label for="auto-backup-format" class="block text-[11px] font-bold text-gray-600 mb-1">Format Arsip</label>
                <select id="auto-backup-format" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-medium text-gray-800 outline-none focus:border-emerald-500">
                    <?php if ($zipSupport): ?>
                    <option value="zip" <?= ($autoConfig['format'] ?? 'zip') === 'zip' ? 'selected' : '' ?>>ZIP Lengkap</option>
                    <?php endif; ?>
                    <option value="html" <?= ($autoConfig['format'] ?? '') === 'html' ? 'selected' : '' ?>>HTML Offline Viewer</option>
                    <option value="json" <?= ($autoConfig['format'] ?? '') === 'json' ? 'selected' : '' ?>>JSON Terstruktur</option>
                    <option value="csv" <?= ($autoConfig['format'] ?? '') === 'csv' ? 'selected' : '' ?>>CSV (Excel)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Media & Retensi</label>
                <label class="flex items-center gap-2 px-3 py-2 bg-white border border-gray-200 rounded-xl cursor-pointer text-xs text-gray-700 font-medium">
                    <input type="checkbox" id="auto-backup-media" <?= !empty($autoConfig['include_media']) ? 'checked' : '' ?> class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Media • Hapus &gt;7 Hari</span>
                </label>
            </div>

            <div>
                <button type="button" id="btn-save-auto-config" class="w-full px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </div>

        <!-- Stored Auto Backups Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Nama File Arsip</th>
                        <th class="py-3 px-4">Format</th>
                        <th class="py-3 px-4 text-right">Ukuran</th>
                        <th class="py-3 px-4">Dibuat Pada</th>
                        <th class="py-3 px-4">Berlaku Hingga (7 Hari)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="auto-backup-files-tbody" class="divide-y divide-gray-100 text-xs sm:text-sm">
                    <?php if (empty($autoFiles)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-400 text-xs">
                            Belum ada file auto-backup tersimpan. Klik <strong>"Jalankan Backup Otomatis Sekarang"</strong> atau tunggu siklus harian otomatis.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($autoFiles as $af): ?>
                        <tr class="hover:bg-gray-50/60 transition">
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-gray-800"><?= htmlspecialchars($af['filename']) ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase"><?= htmlspecialchars($af['format']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-right text-xs font-semibold text-gray-700"><?= htmlspecialchars($af['size_formatted']) ?></td>
                            <td class="py-3 px-4 text-xs text-gray-600 whitespace-nowrap"><?= htmlspecialchars($af['created_at']) ?></td>
                            <td class="py-3 px-4 text-xs whitespace-nowrap">
                                <span class="font-semibold text-amber-700"><?= htmlspecialchars($af['remaining_label']) ?></span>
                                <span class="block text-[10px] text-gray-400">Hapus otomatis: <?= htmlspecialchars($af['expires_at']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= BASEURL ?>/backup/downloadAuto?file=<?= urlencode($af['filename']) ?>" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition">
                                        Download
                                    </a>
                                    <?php if (in_array(strtolower($af['format']), ['zip', 'json', 'csv'], true)): ?>
                                    <button type="button" onclick="window.selectAutoBackupForRestore('<?= htmlspecialchars($af['filename'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-[11px] font-bold transition cursor-pointer" title="Restore chat dari arsip ini">
                                        Restore
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" onclick="window.deleteAutoBackupFile('<?= htmlspecialchars($af['filename'], ENT_QUOTES) ?>')" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 text-[11px] text-gray-500 flex flex-wrap items-center justify-between gap-2">
            <span>Backup harian berjalan otomatis bersama keep-alive engine &amp; Cron cPanel: <code class="bg-white px-1.5 py-0.5 rounded border border-gray-200 text-gray-700">GET <?= htmlspecialchars(BASEURL) ?>/backup/cron</code></span>
            <span class="font-semibold text-emerald-700">Retensi tetap: 7 Hari</span>
        </div>
    </div>

    <!-- Restore Chat Sesuai Device -->
    <div id="restore-chat-card" class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-gray-100 p-5 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-gray-800">Restore Chat Sesuai Device</h3>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold uppercase">ZIP / JSON / CSV</span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    Pulihkan riwayat chat &amp; media dari file backup hasil unduhan atau langsung dari arsip Auto Backup 7 hari ke device pilihan Anda.
                </p>
            </div>
        </div>

        <!-- Step 1: Pilih Sumber Backup -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            <div class="lg:col-span-5">
                <label for="restore-file-input" class="block text-xs font-bold text-gray-700 mb-1.5">1A. Upload File Backup (.zip / .json / .csv)</label>
                <input type="file" id="restore-file-input" accept=".zip,.json,.csv" class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-200 rounded-xl bg-gray-50 cursor-pointer">
            </div>

            <div class="lg:col-span-4">
                <label for="restore-auto-select" class="block text-xs font-bold text-gray-700 mb-1.5">1B. Atau Pilih dari Arsip Auto Backup</label>
                <select id="restore-auto-select" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:bg-white focus:border-indigo-500 outline-none">
                    <option value="">-- Gunakan File Upload (1A) --</option>
                    <?php foreach ($autoFiles as $af): ?>
                        <?php if (in_array(strtolower($af['format']), ['zip', 'json', 'csv'], true)): ?>
                        <option value="<?= htmlspecialchars($af['filename']) ?>"><?= htmlspecialchars($af['filename']) ?> (<?= htmlspecialchars($af['size_formatted']) ?>)</option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="lg:col-span-3">
                <button type="button" id="btn-inspect-restore" class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer">
                    Analisa File Backup
                </button>
            </div>
        </div>

        <!-- Step 2: Pemetaan Source Device -> Target Device -->
        <div id="restore-mapping-panel" class="hidden p-4 sm:p-5 rounded-2xl bg-indigo-50/40 border border-indigo-200/80 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold text-indigo-900" id="restore-inspect-summary">Hasil analisa file backup:</div>
                <span class="text-[11px] text-indigo-700 font-semibold" id="restore-inspect-media-badge"></span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="restore-source-key" class="block text-xs font-bold text-gray-700 mb-1.5">2. Pilih Sumber Device di dalam File Backup</label>
                    <select id="restore-source-key" class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:border-indigo-500 outline-none">
                        <option value="all">Semua Device di dalam File Backup</option>
                    </select>
                </div>

                <div>
                    <label for="restore-target-device-id" class="block text-xs font-bold text-gray-700 mb-1.5">3. Restore ke Target Device Saat Ini</label>
                    <select id="restore-target-device-id" class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-800 font-medium focus:border-indigo-500 outline-none">
                        <option value="0">Otomatis Cocokkan Device Asli (ID / Nomor WA)</option>
                        <?php foreach ($devices as $dev): ?>
                            <option value="<?= intval($dev['id']) ?>">
                                <?= htmlspecialchars($dev['name'] ?: ('Device #' . $dev['id'])) ?>
                                <?= !empty($dev['phone']) ? ' (+' . htmlspecialchars($dev['phone']) . ')' : '' ?>
                                [ID #<?= intval($dev['id']) ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-indigo-200/60">
                <div class="flex flex-wrap items-center gap-4 text-xs text-gray-700">
                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium">
                        <input type="checkbox" id="restore-skip-duplicates" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Lewati pesan duplikat (Aman)</span>
                    </label>
                    <label id="wrap-restore-media" class="inline-flex items-center gap-2 cursor-pointer font-medium">
                        <input type="checkbox" id="restore-include-media" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Pulihkan file media dari arsip ZIP</span>
                    </label>
                </div>

                <button type="button" id="btn-execute-restore" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs sm:text-sm font-bold transition shadow-sm flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Mulai Restore Chat</span>
                </button>
            </div>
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

    function escapeHtmlText(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderAutoBackupFiles(files) {
        const tbody = $('#auto-backup-files-tbody');
        if (!files || !files.length) {
            tbody.html('<tr><td colspan="6" class="py-8 text-center text-gray-400 text-xs">Belum ada file auto-backup tersimpan. Klik <strong>"Jalankan Backup Otomatis Sekarang"</strong> atau tunggu siklus harian otomatis.</td></tr>');
            return;
        }

        let html = '';
        let autoOptHtml = '<option value="">-- Gunakan File Upload (1A) --</option>';
        files.forEach(function(af) {
            const safeName = escapeHtmlText(af.filename);
            const dlUrl = BASEURL + '/backup/downloadAuto?file=' + encodeURIComponent(af.filename);
            if (['ZIP', 'JSON', 'CSV'].includes(String(af.format || '').toUpperCase())) {
                autoOptHtml += `<option value="${safeName}">${safeName} (${escapeHtmlText(af.size_formatted)})</option>`;
            }
            html += `<tr class="hover:bg-gray-50/60 transition">
                <td class="py-3 px-4 font-mono text-xs font-semibold text-gray-800">${safeName}</td>
                <td class="py-3 px-4"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">${escapeHtmlText(af.format)}</span></td>
                <td class="py-3 px-4 text-right text-xs font-semibold text-gray-700">${escapeHtmlText(af.size_formatted)}</td>
                <td class="py-3 px-4 text-xs text-gray-600 whitespace-nowrap">${escapeHtmlText(af.created_at)}</td>
                <td class="py-3 px-4 text-xs whitespace-nowrap">
                    <span class="font-semibold text-amber-700">${escapeHtmlText(af.remaining_label)}</span>
                    <span class="block text-[10px] text-gray-400">Hapus otomatis: ${escapeHtmlText(af.expires_at)}</span>
                </td>
                <td class="py-3 px-4 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                        <a href="${dlUrl}" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition">Download</a>
                        ${['ZIP', 'JSON', 'CSV'].includes(String(af.format || '').toUpperCase()) ? `<button type="button" onclick="window.selectAutoBackupForRestore('${safeName}')" class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-[11px] font-bold transition cursor-pointer" title="Restore chat dari arsip ini">Restore</button>` : ''}
                        <button type="button" onclick="window.deleteAutoBackupFile('${safeName}')" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold transition cursor-pointer">Hapus</button>
                    </div>
                </td>
            </tr>`;
        });
        tbody.html(html);
        $('#restore-auto-select').html(autoOptHtml);
    }

    $('#btn-save-auto-config').on('click', function() {
        const btn = $(this).prop('disabled', true).text('Menyimpan...');
        const enabled = $('#auto-backup-enabled').is(':checked') ? 1 : 0;
        $.ajax({
            url: BASEURL + '/backup/saveAutoConfig',
            type: 'POST',
            data: {
                enabled: enabled,
                mode: $('#auto-backup-mode').val(),
                format: $('#auto-backup-format').val(),
                include_media: $('#auto-backup-media').is(':checked') ? 1 : 0
            },
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success') {
                    const badge = $('#auto-backup-status-badge');
                    if (enabled) {
                        badge.removeClass('bg-gray-100 text-gray-600 border-gray-200').addClass('bg-emerald-50 text-emerald-700 border-emerald-200').text('Aktif • Setiap 1 Hari');
                    } else {
                        badge.removeClass('bg-emerald-50 text-emerald-700 border-emerald-200').addClass('bg-gray-100 text-gray-600 border-gray-200').text('Nonaktif');
                    }
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2500 });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Gagal menyimpan pengaturan.' });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server.' });
            },
            complete: function() {
                btn.prop('disabled', false).text('Simpan Pengaturan');
            }
        });
    });

    $('#btn-run-auto-now').on('click', function() {
        const btn = $(this).prop('disabled', true);
        const origHtml = btn.html();
        btn.text('Membuat Arsip...');

        $.ajax({
            url: BASEURL + '/backup/runAutoNow',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success') {
                    renderAutoBackupFiles(res.files || []);
                    Swal.fire({ icon: 'success', title: 'Auto Backup Selesai', text: res.message, timer: 3200, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Gagal menjalankan backup otomatis.' });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server saat membuat arsip.' });
            },
            complete: function() {
                btn.prop('disabled', false).html(origHtml);
            }
        });
    });

    window.deleteAutoBackupFile = function(filename) {
        Swal.fire({
            icon: 'warning',
            title: 'Hapus File Backup?',
            text: `File "${filename}" akan dihapus permanen dari server.`,
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: BASEURL + '/backup/deleteAuto',
                type: 'POST',
                data: { file: filename },
                dataType: 'json',
                success: function(res) {
                    if (res && res.status === 'success') {
                        renderAutoBackupFiles(res.files || []);
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 2200 });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Gagal menghapus file.' });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server.' });
                }
            });
        });
    };

    // ─── RESTORE CHAT SESUAI DEVICE ──────────────────────────────────────────
    function buildRestoreFormData() {
        const autoFile = $('#restore-auto-select').val() || '';
        const fileEl   = document.getElementById('restore-file-input');
        const fd       = new FormData();

        if (autoFile) {
            fd.append('auto_file', autoFile);
        } else if (fileEl && fileEl.files && fileEl.files.length > 0) {
            fd.append('backup_file', fileEl.files[0]);
        } else {
            return null;
        }
        return fd;
    }

    function runInspectRestore() {
        const fd = buildRestoreFormData();
        if (!fd) {
            Swal.fire({ icon: 'warning', title: 'Pilih File Backup', text: 'Upload file (.zip/.json/.csv) atau pilih salah satu arsip Auto Backup terlebih dahulu.' });
            return;
        }

        const btn = $('#btn-inspect-restore').prop('disabled', true).text('Menganalisa...');
        $.ajax({
            url: BASEURL + '/backup/inspectRestore',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res && res.status === 'success' && res.data) {
                    const d = res.data;
                    const srcSelect = $('#restore-source-key');
                    srcSelect.html(`<option value="all">Semua Device di File (${Number(d.total_messages || 0).toLocaleString('id-ID')} pesan)</option>`);

                    (d.source_devices || []).forEach(function(sd) {
                        const phoneTxt = sd.device_phone ? ` (+${sd.device_phone})` : '';
                        const matchTxt = sd.matched_device_id ? ` → cocok: ${sd.matched_device_name}` : ' → belum ada device cocok (pilih manual di kanan)';
                        srcSelect.append(
                            `<option value="${escapeHtmlText(sd.source_key)}">${escapeHtmlText(sd.device_name)}${escapeHtmlText(phoneTxt)} — ${Number(sd.message_count).toLocaleString('id-ID')} pesan${escapeHtmlText(matchTxt)}</option>`
                        );
                    });

                    // Jika hanya ada 1 source device dan cocok dengan target, bantu preselect target
                    if (d.source_devices && d.source_devices.length === 1 && d.source_devices[0].matched_device_id) {
                        $('#restore-target-device-id').val(String(d.source_devices[0].matched_device_id));
                    } else {
                        $('#restore-target-device-id').val('0');
                    }

                    $('#restore-inspect-summary').text(
                        `Ditemukan ${Number(d.total_messages || 0).toLocaleString('id-ID')} pesan dari ${(d.source_devices || []).length} device sumber.`
                    );
                    if (d.format === 'zip') {
                        $('#restore-inspect-media-badge').text(`${Number(d.media_entries_in_zip || 0).toLocaleString('id-ID')} file media di dalam ZIP`);
                        $('#wrap-restore-media').removeClass('hidden');
                    } else {
                        $('#restore-inspect-media-badge').text(`Format ${String(d.format || '').toUpperCase()} (tanpa bundel media)`);
                        $('#wrap-restore-media').addClass('hidden');
                    }
                    $('#restore-mapping-panel').removeClass('hidden');
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Analisa', text: (res && res.message) || 'File backup tidak dapat dibaca.' });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server saat menganalisa file backup.' });
            },
            complete: function() {
                btn.prop('disabled', false).text('Analisa File Backup');
            }
        });
    }

    $('#btn-inspect-restore').on('click', runInspectRestore);

    $('#restore-file-input').on('change', function() {
        if (this.files && this.files.length > 0) {
            $('#restore-auto-select').val('');
            runInspectRestore();
        }
    });

    $('#restore-auto-select').on('change', function() {
        if ($(this).val()) {
            $('#restore-file-input').val('');
            runInspectRestore();
        }
    });

    window.selectAutoBackupForRestore = function(filename) {
        $('#restore-file-input').val('');
        $('#restore-auto-select').val(filename);
        const card = document.getElementById('restore-chat-card');
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        runInspectRestore();
    };

    $('#btn-execute-restore').on('click', function() {
        const fd = buildRestoreFormData();
        if (!fd) {
            Swal.fire({ icon: 'warning', title: 'Pilih File Backup', text: 'Silakan pilih file backup terlebih dahulu.' });
            return;
        }

        const targetLabel = $('#restore-target-device-id option:selected').text().trim();
        const sourceLabel = $('#restore-source-key option:selected').text().trim();

        Swal.fire({
            icon: 'question',
            title: 'Konfirmasi Restore Chat',
            html: `<div class="text-xs text-left space-y-1.5 text-gray-600">
                <div><strong>Sumber dari File:</strong> ${escapeHtmlText(sourceLabel)}</div>
                <div><strong>Target Device:</strong> ${escapeHtmlText(targetLabel)}</div>
            </div>`,
            showCancelButton: true,
            confirmButtonColor: '#059669',
            confirmButtonText: 'Ya, Restore Sekarang',
            cancelButtonText: 'Batal'
        }).then(function(confirmRes) {
            if (!confirmRes.isConfirmed) return;

            fd.append('source_key', $('#restore-source-key').val() || 'all');
            fd.append('target_device_id', $('#restore-target-device-id').val() || 0);
            fd.append('skip_duplicates', $('#restore-skip-duplicates').is(':checked') ? '1' : '0');
            fd.append('restore_media', $('#restore-include-media').is(':checked') ? '1' : '0');

            const btn = $('#btn-execute-restore').prop('disabled', true);
            const origHtml = btn.html();
            btn.text('Memulihkan Chat...');

            $.ajax({
                url: BASEURL + '/backup/executeRestore',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res) {
                    if (res && res.status === 'success') {
                        refreshBackupPreview();
                        Swal.fire({
                            icon: 'success',
                            title: 'Restore Chat Berhasil!',
                            text: res.message
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Restore Gagal', text: (res && res.message) || 'Terjadi kesalahan saat restore.' });
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server saat menjalankan restore.' });
                },
                complete: function() {
                    btn.prop('disabled', false).html(origHtml);
                }
            });
        });
    });

    updateFormatCardsUI();
})();
</script>
