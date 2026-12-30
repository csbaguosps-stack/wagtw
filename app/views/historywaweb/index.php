<?php
$devices = $data['devices'] ?? [];
$pageTitle = $data['title'] ?? 'History WA Web';
?>

<!-- Header Toolbar Halaman -->
<div class="mb-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div class="flex items-center gap-2.5">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-md shadow-emerald-500/20 shrink-0">
            <!-- WhatsApp Web Icon -->
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm0 18.06c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.12 8.12 0 01-1.25-4.29c0-4.5 3.66-8.16 8.16-8.16 2.18 0 4.23.85 5.77 2.39a8.11 8.11 0 012.4 5.77c-.01 4.5-3.67 8.15-8.17 8.15zm4.47-6.1c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43s-.56-1.34-.76-1.84c-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.55.12.17 1.73 2.65 4.2 3.71.59.25 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.15-1.18-.07-.12-.23-.19-.48-.31z"/>
            </svg>
        </div>
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-xl md:text-2xl font-bold text-gray-800">History WhatsApp Web</h2>
                <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Live Sync
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-0.5">Monitoring percakapan masuk & keluar WhatsApp secara langsung dengan tampilan otentik WhatsApp Web.</p>
        </div>
    </div>

    <!-- Filter Device & Status Action -->
    <div class="flex items-center gap-2.5 flex-wrap">
        <!-- Device Filter Dropdown -->
        <div class="relative min-w-[210px]">
            <select id="waweb-device-filter" class="w-full pl-9 pr-8 py-2 bg-white border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 shadow-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 appearance-none transition-all cursor-pointer">
                <option value="0">🌐 Semua Device WhatsApp</option>
                <?php foreach ($devices as $d): ?>
                    <option value="<?= $d['id'] ?>" data-phone="<?= htmlspecialchars($d['phone']) ?>" data-status="<?= $d['status'] ?>">
                        <?= ($d['status'] === 'connected' ? '🟢' : '🔴') ?> <?= htmlspecialchars($d['name'] ?: 'Device #' . $d['id']) ?> (<?= htmlspecialchars($d['phone'] ?: 'No Phone') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-emerald-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            </div>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </div>
        </div>

        <!-- Tulis Pesan Baru Button -->
        <button type="button" id="btn-open-new-chat-top" class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer" title="Tulis Pesan ke Nomor Baru">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span>Pesan Baru</span>
        </button>

        <!-- Full Screen Toggle Button -->
        <button type="button" id="btn-toggle-fullscreen" class="inline-flex items-center gap-1.5 px-3 py-2 bg-white hover:bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 hover:text-emerald-600 shadow-xs transition-all cursor-pointer" title="Perbesar Layar Penuh seperti WhatsApp Web">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
            <span class="hidden sm:inline">Layar Penuh</span>
        </button>

        <!-- Reload Button -->
        <button id="btn-manual-reload" class="p-2 bg-white hover:bg-gray-50 border border-gray-200 rounded-xl text-gray-600 hover:text-emerald-600 shadow-xs transition-all" title="Segarkan Data Sekarang">
            <svg id="reload-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        </button>
    </div>
</div>

<style>
@media (max-width: 767px) {
    #waweb-main-container.waweb-mobile-chat-open {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100% !important;
        height: 100% !important;
        height: 100dvh !important;
        min-height: 0 !important;
        max-height: none !important;
        border-radius: 0 !important;
        border: none !important;
        z-index: 25 !important;
    }
}
</style>

<!-- ════════════════════════════════════════════════════════════════════════════ -->
<!--  WHATSAPP WEB MAIN CONTAINER (SPLIT PANE)                                     -->
<!-- ════════════════════════════════════════════════════════════════════════════ -->
<div id="waweb-main-container" class="bg-white rounded-2xl md:rounded-3xl shadow-sm border border-gray-200/80 flex overflow-hidden h-[calc(100dvh-16rem)] min-h-[380px] md:h-[calc(100vh-12rem)] md:min-h-[580px] max-h-[820px] relative transition-all duration-200">

    <!-- ──────────────────────────────────────────────────────────────────────── -->
    <!--  LEFT PANE: DAFTAR CHAT / KONTAK                                         -->
    <!-- ──────────────────────────────────────────────────────────────────────── -->
    <div id="waweb-left-pane" class="w-full md:w-[360px] lg:w-[410px] flex-shrink-0 flex flex-col border-r border-gray-200/80 bg-white z-10 transition-all duration-200">
        <!-- Header Panel Kiri -->
        <div class="p-3.5 bg-[#f0f2f5] border-b border-gray-200 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-emerald-600 flex items-center justify-center text-white font-bold text-xs shadow-xs shrink-0">
                    WA
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-gray-800 flex items-center gap-1.5">
                        WhatsApp Chats
                        <span id="badge-total-chats" class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-1.5 py-0.2 rounded-full">0</span>
                    </h3>
                    <p class="text-[10px] text-gray-400 truncate" id="label-active-device">Semua Device</p>
                </div>
            </div>

            <!-- Action Icons di Header Panel Kiri: New Chat, Fullscreen & Auto-Sync -->
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" id="btn-open-new-chat" class="p-1.5 bg-white hover:bg-emerald-50 text-gray-600 hover:text-emerald-700 rounded-lg border border-gray-200 shadow-2xs transition cursor-pointer" title="Tulis Pesan Baru ke Nomor Tujuan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button type="button" id="btn-toggle-fullscreen-inner" class="p-1.5 bg-white hover:bg-emerald-50 text-gray-600 hover:text-emerald-700 rounded-lg border border-gray-200 shadow-2xs transition cursor-pointer" title="Layar Penuh / Keluar Layar Penuh (Esc)">
                    <svg id="fullscreen-icon-enter" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                    <svg id="fullscreen-icon-exit" class="w-4 h-4 hidden text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4H4m0 0l5 5m6-5h5v5m0-5l-5 5M9 15v5H4m0 0l5-5m6 5h5v-5m0 5l-5-5"/></svg>
                </button>
                <div class="flex items-center gap-1 text-[10.5px] text-emerald-700 bg-white px-2 py-1 rounded-lg border border-emerald-200 shadow-2xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>Live</span>
                </div>
            </div>
        </div>

        <!-- Toolbar Pencarian & Filter -->
        <div class="p-3 bg-white border-b border-gray-100 space-y-2">
            <!-- Input Cari -->
            <div class="relative">
                <input type="text" id="waweb-search-input" placeholder="Cari kontak, nomor atau isi chat..." class="w-full pl-9 pr-8 py-2 text-xs bg-[#f0f2f5] focus:bg-white border border-transparent focus:border-emerald-400 rounded-xl outline-none transition-all placeholder:text-gray-400">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <button type="button" id="btn-clear-search" class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Filter Pills (Semua, Chat Masuk, Belum Dibaca) & Tombol Telah Dibaca Semua -->
            <div class="flex items-center justify-between gap-1 text-[11px] pt-0.5">
                <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-0.5">
                    <button type="button" class="waweb-filter-pill px-2.5 py-1 rounded-full font-semibold transition-all bg-emerald-100 text-emerald-800 shrink-0" data-filter="all">Semua</button>
                    <button type="button" class="waweb-filter-pill px-2.5 py-1 rounded-full font-semibold transition-all bg-gray-100 text-gray-600 hover:bg-gray-200 shrink-0" data-filter="in">Masuk</button>
                    <button type="button" class="waweb-filter-pill px-2.5 py-1 rounded-full font-semibold transition-all bg-gray-100 text-gray-600 hover:bg-gray-200 shrink-0" data-filter="unread">Belum Dibaca</button>
                </div>

                <!-- Tombol Telah Dibaca Semua -->
                <button type="button" id="btn-mark-all-read" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 text-[10.5px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 rounded-full transition shadow-2xs hover:shadow-xs active:scale-95 cursor-pointer" title="Tandai semua pesan sebagai telah dibaca">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 16 16"><path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.5 7.5l-.708-.708 4.5-4.5.708.708-4.5 4.5z"/></svg>
                    <span>Telah Dibaca Semua</span>
                </button>
            </div>
        </div>

        <!-- Daftar Percakapan (Scrollable) -->
        <div id="waweb-conversations-list" class="flex-1 overflow-y-auto divide-y divide-gray-50">
            <!-- Skeleton Loading State -->
            <div id="conversations-skeleton" class="p-4 space-y-3">
                <?php for($i=0; $i<5; $i++): ?>
                <div class="flex items-center gap-3 animate-pulse">
                    <div class="w-11 h-11 bg-gray-200 rounded-full shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-3.5 bg-gray-200 rounded w-1/2"></div>
                        <div class="h-2.5 bg-gray-100 rounded w-3/4"></div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>


    <!-- ──────────────────────────────────────────────────────────────────────── -->
    <!--  RIGHT PANE: PERCAKAPAN AKTIF / PESAN CHAT (WHATSAPP WEB THEME)         -->
    <!-- ──────────────────────────────────────────────────────────────────────── -->
    <div id="waweb-right-pane" class="hidden md:flex flex-1 flex-col min-w-0 min-h-0 h-full bg-[#efeae2] relative overflow-hidden transition-all duration-200">

        <!-- ── STATE 1: BELUM ADA CHAT YANG DIPILIH (EMPTY STATE) ────────────── -->
        <div id="waweb-empty-state" class="flex-1 flex flex-col items-center justify-center p-8 text-center bg-[#f0f2f5] border-b-8 border-emerald-500">
            <div class="w-20 h-20 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 mb-4 shadow-sm border border-emerald-100">
                <svg class="w-10 h-10" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm0 18.06c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.12 8.12 0 01-1.25-4.29c0-4.5 3.66-8.16 8.16-8.16 2.18 0 4.23.85 5.77 2.39a8.11 8.11 0 012.4 5.77c-.01 4.5-3.67 8.15-8.17 8.15z"/>
                </svg>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-1">WhatsApp Web Live Gateway</h3>
            <p class="text-xs text-gray-500 max-w-md leading-relaxed">
                Pilih kontak dari daftar di sebelah kiri untuk melihat pesan masuk & keluar secara real-time. Anda juga dapat membalas chat secara langsung dari sini.
            </p>
            <div class="mt-8 flex items-center gap-1.5 text-xs text-gray-400 font-medium">
                <svg class="w-3.5 h-3.5 text-gray-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                <span>Terenkripsi end-to-end melalui WAGTW Gateway</span>
            </div>
        </div>

        <!-- ── STATE 2: ACTIVE CHAT SCREEN ───────────────────────────────────── -->
        <div id="waweb-chat-screen" class="hidden flex-1 flex-col min-h-0 h-full">

            <!-- Chat Top Header -->
            <div class="min-h-[4rem] py-2 md:py-0 md:h-16 bg-[#f0f2f5] border-b border-gray-200 px-3 md:px-4 flex flex-col md:flex-row md:items-center justify-between gap-2 z-10 shrink-0">
                <div class="flex items-center gap-3 min-w-0 w-full md:w-auto">
                    <!-- Mobile Back Button -->
                    <button type="button" id="btn-back-to-list" class="md:hidden p-1.5 -ml-1 text-gray-600 hover:text-gray-900 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>

                    <!-- Contact Avatar -->
                    <div id="chat-header-avatar" class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-xs">
                        WA
                    </div>

                    <!-- Contact Details -->
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h4 id="chat-header-title" class="text-sm font-bold text-gray-900 truncate">+62 812-xxxx-xxxx</h4>
                            <button type="button" id="btn-copy-phone" class="text-gray-400 hover:text-emerald-600 p-0.5 shrink-0" title="Salin Nomor HP">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </div>
                        <p id="chat-header-subtitle" class="text-[11px] text-gray-500 truncate flex items-center gap-1.5">
                            <span id="chat-device-dot" class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <span id="chat-header-device" class="truncate">Device Name</span>
                        </p>
                    </div>
                </div>

                <!-- Chat Action Buttons (Di bawah pada layar mobile, di kanan pada desktop) -->
                <div class="w-full md:w-auto flex items-center justify-between md:justify-end gap-1.5 pt-1.5 md:pt-0 border-t border-gray-200/70 md:border-t-0">
                    <!-- Status & Toggle Bot AI per Kontak -->
                    <button type="button" id="btn-toggle-contact-ai" class="hidden items-center gap-1.5 px-2.5 py-1.5 rounded-xl border text-[11px] font-bold transition shadow-2xs md:mr-1 whitespace-nowrap" title="Status Bot AI untuk kontak ini">
                        <span id="ai-status-dot" class="w-2 h-2 rounded-full shrink-0"></span>
                        <span id="ai-status-label" class="flex items-center gap-1">AI</span>
                    </button>

                    <div class="flex items-center gap-1 shrink-0 ml-auto md:ml-0">
                        <!-- Open in WhatsApp Web / App -->
                        <a id="link-direct-wa" href="#" target="_blank" class="p-2 text-gray-500 hover:text-emerald-600 hover:bg-white rounded-xl transition shadow-2xs" title="Buka langsung di WhatsApp">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm0 18.06c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.12 8.12 0 01-1.25-4.29c0-4.5 3.66-8.16 8.16-8.16 2.18 0 4.23.85 5.77 2.39a8.11 8.11 0 012.4 5.77c-.01 4.5-3.67 8.15-8.17 8.15z"/></svg>
                        </a>
                        
                        <!-- Refresh active chat -->
                        <button type="button" id="btn-refresh-chat" class="p-2 text-gray-500 hover:text-emerald-600 hover:bg-white rounded-xl transition shadow-2xs" title="Segarkan Percakapan Ini">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>

                        <!-- Delete Conversation -->
                        <button type="button" id="btn-delete-conversation" class="p-2 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-xl transition shadow-2xs" title="Hapus Seluruh Riwayat Percakapan Ini">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Chat Messages Scrollable Body (WhatsApp Doodle Background) -->
            <div id="waweb-messages-container" class="flex-1 min-h-0 overflow-y-auto px-3 md:px-8 py-4 md:py-5 space-y-3 relative" style="background-color: #efeae2; background-image: radial-gradient(#dfd9ce 0.85px, transparent 0.85px), radial-gradient(#dfd9ce 0.85px, #efeae2 0.85px); background-size: 34px 34px; background-position: 0 0, 17px 17px;">
                <!-- Messages will be injected here via JavaScript -->
            </div>

            <!-- Bottom Reply & Send Bar -->
            <div class="bg-[#f0f2f5] border-t border-gray-200 px-2.5 py-2 md:px-4 md:py-3 z-10 shrink-0 space-y-2" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
                <!-- Preview Media / File Sebelum Dikirim -->
                <div id="chat-media-preview-bar" class="hidden bg-white border border-emerald-200 rounded-2xl p-2 md:p-2.5 flex items-center justify-between gap-2.5 shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div id="chat-media-thumb-wrap" class="w-11 h-11 md:w-12 md:h-12 rounded-xl bg-emerald-50 flex items-center justify-center overflow-hidden shrink-0 border border-emerald-100">
                            <img id="chat-media-thumb" src="" alt="Preview" class="hidden w-full h-full object-cover">
                            <svg id="chat-media-doc-icon" class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p id="chat-media-filename" class="text-xs font-bold text-gray-800 truncate">file.jpg</p>
                            <p id="chat-media-filesize" class="text-[11px] text-gray-400">0 KB</p>
                        </div>
                    </div>
                    <button type="button" id="btn-remove-media" class="p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition cursor-pointer shrink-0" title="Batalkan Lampiran">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="form-send-message" class="flex items-end gap-1.5 md:gap-2">
                    <input type="hidden" id="active-chat-device-id" value="">
                    <input type="hidden" id="active-chat-contact" value="">
                    <input type="file" id="chat-media-input" class="hidden" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar">

                    <!-- Tombol Lampirkan Foto / File -->
                    <button type="button" id="btn-attach-media" class="w-9 h-9 md:w-10 md:h-10 rounded-full md:rounded-2xl bg-white hover:bg-gray-100 border border-gray-200 text-gray-600 hover:text-emerald-600 flex items-center justify-center shadow-2xs transition-all shrink-0 cursor-pointer" title="Kirim Foto atau File (atau Paste Gambar langsung)">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    </button>

                    <!-- Input Teks Chat -->
                    <div class="flex-1 min-w-0 relative">
                        <textarea id="chat-input-text" rows="1" placeholder="Ketik pesan atau tempel foto..." class="w-full block bg-white border border-gray-200 rounded-2xl px-3.5 py-2 md:px-4 md:py-2.5 text-sm leading-snug text-gray-800 placeholder:text-gray-400 focus:ring-2 focus:ring-emerald-400 focus:border-emerald-500 outline-none transition resize-none max-h-28 shadow-xs"></textarea>
                    </div>

                    <!-- Tombol Kirim -->
                    <button type="submit" id="btn-send-message" class="w-9 h-9 md:w-10 md:h-10 rounded-full md:rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white flex items-center justify-center shadow-md shadow-emerald-500/20 transition-all shrink-0 cursor-pointer" title="Kirim Pesan (Enter)">
                        <svg class="w-4 h-4 transform rotate-45 -ml-0.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"/></svg>
                    </button>
                </form>
            </div>

        </div>

    </div>

</div>

<!-- ════════════════════════════════════════════════════════════════════════════ -->
<!--  MODAL: TULIS PESAN BARU KE NOMOR TUJUAN                                    -->
<!-- ════════════════════════════════════════════════════════════════════════════ -->
<div id="waweb-new-chat-modal" class="hidden fixed inset-0 z-[60] bg-black/50 backdrop-blur-xs items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-[#008069] text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                <div>
                    <h4 class="text-sm font-bold">Tulis Pesan WhatsApp Baru</h4>
                    <p class="text-[11px] text-emerald-100">Mulai obrolan baru atau kirim pesan ke nomor tujuan</p>
                </div>
            </div>
            <button type="button" id="btn-close-new-chat" class="p-1 hover:bg-white/15 rounded-lg transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="form-new-chat" class="p-5 space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Device Pengirim</label>
                <select id="new-chat-device-id" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-800 focus:ring-2 focus:ring-emerald-500 outline-none">
                    <?php if (empty($devices)): ?>
                        <option value="0">Belum ada device terdaftar</option>
                    <?php else: ?>
                        <?php foreach ($devices as $d): ?>
                            <option value="<?= $d['id'] ?>" data-name="<?= htmlspecialchars($d['name'] ?: 'Device #' . $d['id']) ?>" data-phone="<?= htmlspecialchars($d['phone'] ?: '') ?>" data-status="<?= htmlspecialchars($d['status']) ?>">
                                <?= ($d['status'] === 'connected' ? '🟢' : '🔴') ?> <?= htmlspecialchars($d['name'] ?: 'Device #' . $d['id']) ?> (<?= htmlspecialchars($d['phone'] ?: 'Belum Terhubung') ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Nomor WhatsApp Tujuan</label>
                <input type="text" id="new-chat-phone" placeholder="Contoh: 081234567890 atau 6281234567890" class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:bg-white focus:ring-2 focus:ring-emerald-500 outline-none" required>
                <p class="text-[11px] text-gray-400 mt-1">Awalan 0 akan otomatis diubah menjadi kode negara 62.</p>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1.5">Pesan Pertama <span class="font-normal text-gray-400">(opsional, atau langsung buka chat)</span></label>
                <textarea id="new-chat-message" rows="3" placeholder="Ketik pesan yang ingin langsung dikirim..." class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-800 focus:bg-white focus:ring-2 focus:ring-emerald-500 outline-none resize-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="btn-open-chat-room" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition cursor-pointer">
                    Buka Ruang Chat
                </button>
                <button type="submit" id="btn-send-new-chat" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
                    Kirim Pesan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════════════════════ -->
<!--  MODAL: IMAGE LIGHTBOX ZOOM (ALA WHATSAPP WEB)                               -->
<!-- ════════════════════════════════════════════════════════════════════════════ -->
<div id="waweb-lightbox-modal" class="hidden fixed inset-0 z-[70] bg-black/85 backdrop-blur-xs flex-col items-center justify-center p-4">
    <div class="w-full max-w-4xl flex items-center justify-between text-white mb-3">
        <span id="lightbox-caption" class="text-xs md:text-sm font-medium truncate pr-4">Pratinjau Gambar</span>
        <div class="flex items-center gap-2 shrink-0">
            <a id="lightbox-download" href="#" download class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white/15 hover:bg-white/25 rounded-lg text-xs font-semibold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Unduh</span>
            </a>
            <button type="button" id="btn-close-lightbox" class="p-1.5 bg-white/15 hover:bg-red-500/80 rounded-lg transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
    <img id="lightbox-img" src="" alt="Preview" class="max-h-[82vh] max-w-full rounded-xl shadow-2xl object-contain">
</div>

<!-- ════════════════════════════════════════════════════════════════════════════ -->
<!--  JAVASCRIPT LOGIC UNTUK WHATSAPP WEB UI                                    -->
<!-- ════════════════════════════════════════════════════════════════════════════ -->
<script>
(function() {
    let allConversations = [];
    let currentFilter = 'all';
    let activeConversation = null; // { device_id, contact_phone, contact_display, device_name, device_phone }
    let latestMessageId = 0;
    let isFetchingMessages = false;
    let isFetchingConversations = false;
    let isSending = false;
    let isTogglingAi = false;
    let currentContactAiStatus = null;
    let lastAiStatusSignature = '';
    let pollIntervalId = null;
    let lastConversationsJson = '';
    let selectedMediaFile = null;
    let isFullscreen = false;

    // Inisialisasi saat halaman dimuat
    function initWaWeb() {
        loadConversations();
        startPolling();
        bindGlobalEvents();
    }

    // Format jam 24 jam HH:mm:ss lokal untuk bubble optimistik
    function formatCurrentTime() {
        const d = new Date();
        const h = String(d.getHours()).padStart(2, '0');
        const m = String(d.getMinutes()).padStart(2, '0');
        const s = String(d.getSeconds()).padStart(2, '0');
        return h + ':' + m + ':' + s;
    }

    function startPolling() {
        if (pollIntervalId) {
            clearInterval(pollIntervalId);
            pollIntervalId = null;
        }

        // Polling setiap 2 detik (2000 ms) agar percakapan masuk & keluar tampil langsung tanpa refresh
        pollIntervalId = setInterval(pollUpdates, 2000);

        // Daftarkan ke interval manager global SPA jika tersedia
        if (window.appIntervals && Array.isArray(window.appIntervals)) {
            window.appIntervals.push(pollIntervalId);
        }
    }

    function bindGlobalEvents() {
        // Tangkap event pesan baru dari background poller main.js jika ada
        const onGlobalNewMsg = function(e) {
            if ($('#waweb-conversations-list').length > 0) {
                loadConversations(true);
                if (activeConversation) {
                    loadMessages(activeConversation.device_id, activeConversation.contact_phone, true);
                }
            }
        };
        window.addEventListener('wagtw:new_message', onGlobalNewMsg);
    }

    // ─── AMBIL DAFTAR CHAT DARI SERVER ──────────────────────────────────────────
    function loadConversations(isBackground = false) {
        if (isFetchingConversations) return;
        isFetchingConversations = true;

        const deviceId = $('#waweb-device-filter').val() || 0;
        const search   = $('#waweb-search-input').val() || '';

        if (!isBackground) {
            $('#conversations-skeleton').removeClass('hidden');
        }

        const reloadIcon = document.getElementById('reload-icon');
        if (reloadIcon && !isBackground) reloadIcon.classList.add('animate-spin');

        $.ajax({
            url: BASEURL + '/historywaweb/getConversations',
            type: 'GET',
            data: { device_id: deviceId, search: search },
            dataType: 'json',
            success: function(res) {
                if (reloadIcon) reloadIcon.classList.remove('animate-spin');
                if (res.status === 'success') {
                    allConversations = res.data || [];
                    const currentJson = JSON.stringify(allConversations);
                    // Hanya re-render jika data benar-benar berubah untuk menghindari jitter scroll
                    if (!isBackground || currentJson !== lastConversationsJson) {
                        lastConversationsJson = currentJson;
                        renderConversationsList();
                    }
                }
            },
            error: function() {
                if (reloadIcon) reloadIcon.classList.remove('animate-spin');
            },
            complete: function() {
                isFetchingConversations = false;
            }
        });
    }

    // ─── RENDER DAFTAR CHAT DI PANEL KIRI ──────────────────────────────────────
    function renderConversationsList() {
        $('#conversations-skeleton').addClass('hidden');
        const container = $('#waweb-conversations-list');
        const search = ($('#waweb-search-input').val() || '').toLowerCase().trim();

        let filtered = allConversations.filter(c => {
            if (currentFilter === 'in' && c.last_direction !== 'in') return false;
            if (currentFilter === 'unread' && c.unread_count <= 0) return false;
            if (search) {
                const matchPhone   = c.contact_phone.toLowerCase().includes(search);
                const matchDisplay = c.contact_display.toLowerCase().includes(search);
                const matchMsg     = (c.last_message || '').toLowerCase().includes(search);
                const matchDev     = (c.device_name || '').toLowerCase().includes(search);
                if (!matchPhone && !matchDisplay && !matchMsg && !matchDev) return false;
            }
            return true;
        });

        $('#badge-total-chats').text(filtered.length);

        if (filtered.length === 0) {
            container.html(`
                <div class="p-8 text-center text-gray-400">
                    <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-2 text-gray-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </div>
                    <p class="text-xs font-semibold text-gray-600">Tidak ada percakapan</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Pesan masuk atau keluar akan otomatis tampil di sini.</p>
                </div>
            `);
            return;
        }

        let html = '';
        filtered.forEach(c => {
            const cleanActivePhone  = activeConversation ? String(activeConversation.contact_phone).replace(/[^0-9]/g, '') : '';
            const cleanContactPhone = String(c.contact_phone).replace(/[^0-9]/g, '');
            const isActive = activeConversation && 
                             cleanActivePhone === cleanContactPhone &&
                             (activeConversation.device_id === 0 || c.device_id === 0 || activeConversation.device_id === c.device_id);

            // Checkmark icon untuk pesan keluar
            let checkmarkHtml = '';
            if (c.last_direction === 'out') {
                if (c.last_status === 'read') {
                    checkmarkHtml = `<svg class="w-3.5 h-3.5 text-[#53bdeb] inline-block mr-1 shrink-0" fill="currentColor" viewBox="0 0 16 16"><path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.5 7.5l-.708-.708 4.5-4.5.708.708-4.5 4.5z"/></svg>`;
                } else {
                    checkmarkHtml = `<svg class="w-3.5 h-3.5 text-gray-400 inline-block mr-1 shrink-0" fill="currentColor" viewBox="0 0 16 16"><path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.5 7.5l-.708-.708 4.5-4.5.708.708-4.5 4.5z"/></svg>`;
                }
            }

            // Unread badge (hanya tampil jika bukan percakapan aktif yang sedang dilihat)
            const showUnread = c.unread_count > 0 && !isActive;
            const unreadBadge = showUnread 
                ? `<span class="bg-emerald-500 text-white text-[10px] font-bold min-w-5 h-5 px-1.5 rounded-full flex items-center justify-center shrink-0 shadow-2xs">${c.unread_count}</span>` 
                : '';

            html += `
                <div class="chat-contact-item p-3 flex items-center gap-3 cursor-pointer transition-colors hover:bg-[#f5f6f6] ${isActive ? 'bg-[#f0f2f5] border-l-4 border-emerald-500' : ''}" 
                     data-device-id="${c.device_id}" 
                     data-contact="${escapeHtml(c.contact_phone)}" 
                     data-display="${escapeHtml(c.contact_display)}"
                     data-device-name="${escapeHtml(c.device_name)}"
                     data-device-phone="${escapeHtml(c.device_phone)}"
                     data-avatar-color="${c.avatar_color}"
                     data-avatar-text="${c.avatar_text}">
                    
                    <!-- Avatar Kontak -->
                    <div class="w-12 h-12 rounded-full ${c.avatar_color} flex items-center justify-center text-white font-bold text-sm shrink-0 shadow-xs select-none">
                        ${c.avatar_text}
                    </div>

                    <!-- Info Kontak & Cuplikan Pesan -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-0.5">
                            <h4 class="text-xs sm:text-sm font-bold text-gray-900 truncate">${escapeHtml(c.contact_display)}</h4>
                            <span class="text-[10px] text-gray-400 font-medium shrink-0 ml-2">${c.time_formatted}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-gray-500 truncate flex items-center">
                                ${checkmarkHtml}
                                <span class="truncate">${escapeHtml(c.last_message || 'Tidak ada pesan')}</span>
                            </p>
                            ${unreadBadge}
                        </div>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="text-[10px] text-gray-400 bg-gray-100 px-1.5 py-0.5 rounded font-mono truncate">📱 ${escapeHtml(c.device_name)}</span>
                        </div>
                    </div>
                </div>
            `;
        });

        container.html(html);
    }

    // ─── BUKA PERCAKAPAN KONTAK (PANEL KANAN) ──────────────────────────────────
    function openConversation(deviceId, contactPhone, contactDisplay, deviceName, devicePhone, avatarColor, avatarText) {
        deviceId       = parseInt(deviceId) || 0;
        contactPhone   = String(contactPhone || '').trim();
        contactDisplay = String(contactDisplay || contactPhone).trim();
        deviceName     = String(deviceName || '').trim();
        devicePhone    = String(devicePhone || '').trim();

        if (!contactPhone) return;

        activeConversation = {
            device_id: deviceId,
            contact_phone: contactPhone,
            contact_display: contactDisplay,
            device_name: deviceName,
            device_phone: devicePhone,
            avatar_color: avatarColor,
            avatar_text: avatarText
        };

        // Reset status unread di memori lokal secara instan
        const cleanPhone = contactPhone.replace(/[^0-9]/g, '');
        const targetConv = allConversations.find(c => String(c.contact_phone).replace(/[^0-9]/g, '') === cleanPhone);
        if (targetConv) {
            targetConv.unread_count = 0;
        }

        // Update form hidden inputs
        $('#active-chat-device-id').val(deviceId);
        $('#active-chat-contact').val(contactPhone);

        // Update Chat Header Info
        $('#chat-header-title').text(contactDisplay);
        const devLabel = (deviceName || ('Device #' + deviceId)) + (devicePhone ? ' (+' + devicePhone + ')' : '');
        $('#chat-header-device').text(devLabel);
        
        const avatarInitial = avatarText || (cleanPhone.length >= 2 ? cleanPhone.slice(-2) : 'WA');
        $('#chat-header-avatar')
            .attr('class', `w-10 h-10 rounded-full ${avatarColor || 'bg-emerald-600'} flex items-center justify-center text-white font-bold text-xs shrink-0 shadow-xs select-none`)
            .text(avatarInitial);
        
        $('#link-direct-wa').attr('href', 'https://wa.me/' + cleanPhone);

        // Switch to chat screen
        $('#waweb-empty-state').addClass('hidden');
        $('#waweb-chat-screen').removeClass('hidden').addClass('flex');

        // Responsive Mobile handling
        $('#waweb-left-pane').addClass('hidden md:flex');
        $('#waweb-right-pane').removeClass('hidden').addClass('flex');
        $('#waweb-main-container').addClass('waweb-mobile-chat-open');

        // Highlight active contact item & bersihkan unread badge di list
        $('.chat-contact-item').removeClass('bg-[#f0f2f5] border-l-4 border-emerald-500');
        const activeItem = $(`.chat-contact-item[data-contact="${escapeHtml(contactPhone)}"]`);
        activeItem.addClass('bg-[#f0f2f5] border-l-4 border-emerald-500');
        activeItem.find('.bg-emerald-500').remove();

        // Reset sementara indikator AI sambil memuat status terbaru kontak
        currentContactAiStatus = null;
        lastAiStatusSignature = '';
        $('#btn-toggle-contact-ai').addClass('hidden').removeClass('flex');

        // Muat pesan dari database
        loadMessages(deviceId, contactPhone, false);
    }

    // ─── AMBIL PESAN CHAT DARI SERVER ──────────────────────────────────────────
    function loadMessages(deviceId, contactPhone, isPolling = false) {
        if (isFetchingMessages) return;
        isFetchingMessages = true;

        deviceId = parseInt(deviceId) || 0;
        contactPhone = String(contactPhone || '').trim();

        if (!contactPhone) {
            isFetchingMessages = false;
            return;
        }

        const container = $('#waweb-messages-container');
        if (!isPolling) {
            container.html(`
                <div class="flex items-center justify-center h-full">
                    <div class="flex items-center gap-2 bg-white/90 backdrop-blur-xs px-4 py-2 rounded-xl shadow-xs text-xs text-gray-600 font-semibold">
                        <svg class="w-4 h-4 text-emerald-600 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Memuat riwayat chat...
                    </div>
                </div>
            `);
            latestMessageId = 0;
        }

        $.ajax({
            url: BASEURL + '/historywaweb/getMessages',
            type: 'GET',
            data: { 
                device_id: deviceId, 
                contact: contactPhone,
                after_id: isPolling ? latestMessageId : 0 
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    if (res.ai_status) {
                        renderContactAiStatus(res.ai_status);
                    }
                    const messages = res.messages || [];

                    if (!isPolling) {
                        renderAllMessages(messages);
                    } else if (messages.length > 0) {
                        appendNewMessages(messages);
                    }
                } else {
                    if (!isPolling) {
                        container.html(`
                            <div class="flex flex-col items-center justify-center h-full text-center p-6 text-gray-500">
                                <p class="text-xs font-semibold text-red-500 mb-1">Gagal memuat pesan</p>
                                <p class="text-[11px] text-gray-400">${escapeHtml(res.message || 'Terjadi kesalahan')}</p>
                            </div>
                        `);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('[WA Web] Gagal memuat pesan:', status, error, xhr.responseText);
                if (!isPolling) {
                    container.html(`
                        <div class="flex flex-col items-center justify-center h-full text-center p-6 text-gray-500">
                            <p class="text-xs font-semibold text-red-500 mb-1">Terjadi kesalahan koneksi</p>
                            <p class="text-[11px] text-gray-400">Silakan klik ikon segarkan untuk mencoba lagi.</p>
                        </div>
                    `);
                }
            },
            complete: function() {
                isFetchingMessages = false;
            }
        });
    }

    // ─── RENDER SELURUH PESAN KE BODY CHAT ─────────────────────────────────────
    function renderAllMessages(messages) {
        const container = $('#waweb-messages-container');
        container.empty();

        if (messages.length === 0) {
            container.html(`
                <div class="flex flex-col items-center justify-center h-full text-center p-6">
                    <div class="w-12 h-12 bg-white/80 rounded-2xl flex items-center justify-center text-gray-400 mb-2 shadow-2xs">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </div>
                    <p class="text-xs font-semibold text-gray-700">Belum ada percakapan dengan kontak ini</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Kirim pesan pertama Anda melalui kolom input di bawah.</p>
                </div>
            `);
            return;
        }

        let currentDateGroup = '';
        messages.forEach(m => {
            const numId = parseInt(m.id) || 0;
            if (numId > latestMessageId) latestMessageId = numId;

            // Tanggal Divider
            if (m.date_label !== currentDateGroup) {
                currentDateGroup = m.date_label;
                container.append(`
                    <div class="flex justify-center my-3">
                        <span class="bg-white/90 backdrop-blur-xs text-gray-600 text-[10px] font-bold px-3 py-1 rounded-lg shadow-2xs uppercase tracking-wider select-none">
                            ${m.date_label}
                        </span>
                    </div>
                `);
            }

            container.append(buildMessageBubbleHtml(m));
        });

        scrollToBottom();
    }

    // ─── TAMBAHKAN PESAN BARU DARI POLLING / PENGIRIMAN ────────────────────────
    function appendNewMessages(newMessages) {
        const container = $('#waweb-messages-container');
        let hasIncoming = false;

        newMessages.forEach(m => {
            const numId = parseInt(m.id) || 0;
            if (numId > latestMessageId) latestMessageId = numId;

            // Jika ini pesan keluar (out) terkonfirmasi, bersihkan bubble sementara (optimistic)
            if (m.direction === 'out') {
                const tempMatches = $('.temp-bubble').filter(function() {
                    return $(this).attr('data-msg-text') === m.message;
                });
                if (tempMatches.length > 0) {
                    tempMatches.first().remove();
                } else {
                    $('.temp-bubble').first().remove();
                }
            }

            // Mencegah duplikasi elemen bubble jika ID sudah ada di layar
            if ($('#msg-row-' + m.id).length === 0) {
                container.append(buildMessageBubbleHtml(m));
            }

            if (m.direction === 'in') {
                hasIncoming = true;
            }
        });

        scrollToBottom();

        // Bunyikan notifikasi jika ada pesan masuk baru
        if (hasIncoming && typeof playNotificationSound === 'function') {
            playNotificationSound();
        }
    }

    // ─── BUAT HTML BUBBLE PESAN ALA WHATSAPP WEB ──────────────────────────────
    function buildMediaHtml(m) {
        const mediaUrl = m.media_url || '';
        if (!mediaUrl) return '';

        const msgType = (m.msg_type || '').toLowerCase();
        const fileName = m.file_name || mediaUrl.split('/').pop() || 'file';
        const ext = (fileName.split('.').pop() || '').toLowerCase();

        const isImage = msgType === 'image' || msgType === 'sticker' || ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext);
        const isVideo = msgType === 'video' || ['mp4', 'mov', '3gp', 'webm', 'mkv'].includes(ext);
        const isAudio = msgType === 'audio' || ['mp3', 'ogg', 'wav', 'm4a', 'aac'].includes(ext);

        if (isImage) {
            const safeUrl = escapeHtml(mediaUrl);
            const safeCap = escapeHtml(m.message && m.message !== '📷 Foto' && m.message !== '🎭 Stiker' ? m.message : fileName);
            return `
                <div class="mb-1.5 overflow-hidden rounded-xl bg-black/5">
                    <img src="${safeUrl}" alt="${safeCap}" loading="lazy"
                         data-lightbox-url="${safeUrl}" data-lightbox-caption="${safeCap}"
                         class="waweb-lightbox-trigger ${msgType === 'sticker' ? 'max-h-40 max-w-40 object-contain' : 'max-h-72 w-auto max-w-full object-cover'} rounded-xl cursor-pointer hover:opacity-95 transition">
                </div>
            `;
        }

        if (isVideo) {
            return `
                <div class="mb-1.5 overflow-hidden rounded-xl bg-black">
                    <video controls preload="metadata" class="max-h-72 w-full rounded-xl">
                        <source src="${escapeHtml(mediaUrl)}">
                        Browser Anda tidak mendukung pemutaran video.
                    </video>
                </div>
            `;
        }

        if (isAudio) {
            return `
                <div class="mb-1.5">
                    <audio controls preload="metadata" class="w-56 md:w-64 h-10">
                        <source src="${escapeHtml(mediaUrl)}">
                    </audio>
                </div>
            `;
        }

        // Dokumen / File (PDF, Office, ZIP, dll.) ala kartu file WhatsApp Web
        const displayExt = (ext || 'FILE').toUpperCase().slice(0, 5);
        return `
            <a href="${escapeHtml(mediaUrl)}" target="_blank" download="${escapeHtml(fileName)}"
               class="mb-1.5 flex items-center gap-3 p-2.5 rounded-xl bg-black/5 hover:bg-black/10 border border-black/5 transition group/file">
                <div class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-[10px] shrink-0 shadow-2xs">
                    ${escapeHtml(displayExt)}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-gray-800 truncate">${escapeHtml(fileName)}</p>
                    <p class="text-[10px] text-gray-500">Klik untuk membuka / mengunduh file</p>
                </div>
                <svg class="w-4 h-4 text-gray-500 group-hover/file:text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            </a>
        `;
    }

    function buildMessageBubbleHtml(m) {
        const isOut = (m.direction === 'out');
        const mediaHtml = buildMediaHtml(m);

        // Sembunyikan teks placeholder default (misal "📷 Foto") jika media visualnya sudah tampil
        let rawMsgText = m.message || '';
        if (mediaHtml && ['📷 Foto', '🎥 Video', '🎭 Stiker'].includes(rawMsgText.trim())) {
            rawMsgText = '';
        } else if (mediaHtml && m.msg_type === 'document' && rawMsgText.startsWith('📄 ')) {
            rawMsgText = '';
        }
        const formattedText = rawMsgText ? formatWhatsAppText(rawMsgText) : '';

        // Checkmarks untuk bubble keluar
        let checkmarkHtml = '';
        if (isOut) {
            if (m.status === 'read') {
                checkmarkHtml = `<svg class="w-3.5 h-3.5 text-[#53bdeb] ml-1" fill="currentColor" viewBox="0 0 16 16"><path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.5 7.5l-.708-.708 4.5-4.5.708.708-4.5 4.5z"/></svg>`;
            } else if (m.status === 'pending') {
                // Ikon jam pasir berkedip halus untuk status pending optimistik
                checkmarkHtml = `<svg class="w-3 h-3 text-gray-400 ml-1 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            } else {
                checkmarkHtml = `<svg class="w-3.5 h-3.5 text-gray-400 ml-1" fill="currentColor" viewBox="0 0 16 16"><path d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0l7-7zm-4.5 7.5l-.708-.708 4.5-4.5.708.708-4.5 4.5z"/></svg>`;
            }
        }

        if (isOut) {
            // Outgoing bubble (Kanan - WhatsApp Hijau Lembut #d9fdd3)
            return `
                <div class="flex justify-end mb-2 group msg-item" id="msg-row-${m.id}">
                    <div class="max-w-[85%] md:max-w-[72%] bg-[#d9fdd3] rounded-2xl rounded-tr-none px-3.5 py-2 shadow-xs text-gray-900 text-xs md:text-sm relative">
                        ${mediaHtml}
                        ${formattedText ? `<div class="whitespace-pre-wrap break-words leading-relaxed select-text">${formattedText}</div>` : ''}
                        <div class="flex items-center justify-end text-[10px] text-gray-500 mt-1 select-none">
                            <span>${m.time}</span>
                            ${checkmarkHtml}
                            <button type="button" onclick="deleteSingleMessage(${m.id})" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-red-500 ml-2 transition" title="Hapus pesan ini">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        } else {
            // Incoming bubble (Kiri - Putih Bersih)
            return `
                <div class="flex justify-start mb-2 group msg-item" id="msg-row-${m.id}">
                    <div class="max-w-[85%] md:max-w-[72%] bg-white rounded-2xl rounded-tl-none px-3.5 py-2 shadow-xs text-gray-900 text-xs md:text-sm relative border border-gray-100">
                        ${mediaHtml}
                        ${formattedText ? `<div class="whitespace-pre-wrap break-words leading-relaxed select-text">${formattedText}</div>` : ''}
                        <div class="flex items-center justify-end text-[10px] text-gray-400 mt-1 select-none">
                            <span>${m.time}</span>
                            <button type="button" onclick="deleteSingleMessage(${m.id})" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-red-500 ml-2 transition" title="Hapus pesan ini">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }
    }

    // ─── POLLING OTOMATIS BACKGROUND (SETIAP 2 DETIK) ──────────────────────────
    function pollUpdates() {
        // Segarkan daftar percakapan
        loadConversations(true);

        // Jika ada percakapan aktif terbuka, polling pesan baru
        if (activeConversation) {
            loadMessages(activeConversation.device_id, activeConversation.contact_phone, true);
        }
    }

    // ─── KIRIM PESAN LANGSUNG ─────────────────────────────────────────────────
    $('#form-send-message').on('submit', function(e) {
        e.preventDefault();
        sendMessageAction();
    });

    // Kirim pesan saat Enter ditekan (tanpa shift)
    $('#chat-input-text').on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessageAction();
        }
    });

    function sendMessageAction() {
        if (isSending) return;

        const deviceId = $('#active-chat-device-id').val();
        const contact  = $('#active-chat-contact').val();
        const input    = $('#chat-input-text');
        const message  = input.val().trim();
        const fileToSend = selectedMediaFile;

        if (!deviceId || !contact || (!message && !fileToSend)) return;

        isSending = true;
        const sendBtn = $('#btn-send-message');
        sendBtn.prop('disabled', true).addClass('opacity-75');

        // Hapus empty state jika ini pesan pertama pada kontak baru
        $('#waweb-messages-container').find('.flex-col.items-center.justify-center.h-full').remove();

        // Optimistic UI Append dengan kelas temp-bubble
        const tempId = 'temp-' + Date.now();
        let previewObjUrl = null;
        let optMsgType = 'text';
        let optFileName = fileToSend ? fileToSend.name : null;

        if (fileToSend) {
            previewObjUrl = URL.createObjectURL(fileToSend);
            if (fileToSend.type.startsWith('image/')) optMsgType = 'image';
            else if (fileToSend.type.startsWith('video/')) optMsgType = 'video';
            else if (fileToSend.type.startsWith('audio/')) optMsgType = 'audio';
            else optMsgType = 'document';
        }

        const tempMsg = {
            id: tempId,
            direction: 'out',
            message: message || (fileToSend ? (optMsgType === 'image' ? '📷 Foto' : '📄 ' + optFileName) : ''),
            msg_type: optMsgType,
            media_url: previewObjUrl,
            file_name: optFileName,
            time: formatCurrentTime(),
            status: 'pending'
        };
        const tempBubbleHtml = $(buildMessageBubbleHtml(tempMsg))
            .addClass('temp-bubble')
            .attr('data-msg-text', tempMsg.message);

        $('#waweb-messages-container').append(tempBubbleHtml);
        scrollToBottom();

        const formData = new FormData();
        formData.append('device_id', deviceId);
        formData.append('contact', contact);
        formData.append('message', message);
        if (fileToSend) {
            formData.append('media', fileToSend);
        }

        input.val('').focus();
        clearSelectedMedia();

        $.ajax({
            url: BASEURL + '/historywaweb/sendMessage',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    if (res.ai_status) {
                        renderContactAiStatus(res.ai_status);
                    }
                    // Segarkan langsung pesan dan daftar percakapan
                    loadMessages(deviceId, contact, true);
                    loadConversations(true);
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Kirim!', text: res.message });
                    $(`#msg-row-${tempId}`).remove();
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan koneksi saat mengirim pesan.' });
                $(`#msg-row-${tempId}`).remove();
            },
            complete: function() {
                if (previewObjUrl) URL.revokeObjectURL(previewObjUrl);
                isSending = false;
                sendBtn.prop('disabled', false).removeClass('opacity-75');
            }
        });
    }

    // ─── HAPUS PESAN TUNGGAL ──────────────────────────────────────────────────
    window.deleteSingleMessage = function(id) {
        Swal.fire({
            title: 'Hapus Pesan?',
            text: 'Pesan ini akan dihapus dari riwayat.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonText: 'Batal',
            confirmButtonText: 'Ya, Hapus'
        }).then(result => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: BASEURL + '/historywaweb/deleteMessage',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        $(`#msg-row-${id}`).fadeOut(200, function() { $(this).remove(); });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }
            });
        });
    };

    // ─── HAPUS SELURUH PERCAKAPAN ─────────────────────────────────────────────
    $('#btn-delete-conversation').on('click', function() {
        if (!activeConversation) return;

        Swal.fire({
            title: 'Hapus Seluruh Percakapan?',
            text: `Semua riwayat chat dengan ${activeConversation.contact_display} akan dihapus secara permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonText: 'Batal',
            confirmButtonText: 'Ya, Hapus Semua'
        }).then(result => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: BASEURL + '/historywaweb/deleteConversation',
                type: 'POST',
                data: {
                    device_id: activeConversation.device_id,
                    contact: activeConversation.contact_phone
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire({ icon: 'success', title: 'Terhapus!', text: res.message, timer: 1200, showConfirmButton: false });
                        activeConversation = null;
                        $('#waweb-chat-screen').addClass('hidden').removeClass('flex');
                        $('#waweb-empty-state').removeClass('hidden');
                        loadConversations();
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }
            });
        });
    });

    // ─── TANDAI SEMUA TELAH DIBACA ────────────────────────────────────────────
    $('#btn-mark-all-read').on('click', function(e) {
        e.preventDefault();
        const deviceId = $('#waweb-device-filter').val() || 0;
        const totalUnread = allConversations.reduce((acc, c) => acc + (parseInt(c.unread_count) || 0), 0);

        if (totalUnread === 0) {
            Swal.fire({
                icon: 'info',
                title: 'Tidak Ada Pesan Baru',
                text: 'Semua pesan sudah dalam status telah dibaca.',
                timer: 1600,
                showConfirmButton: false
            });
            return;
        }

        Swal.fire({
            title: 'Tandai Telah Dibaca Semua?',
            text: `Tandai seluruh pesan (${totalUnread} pesan belum dibaca) sebagai telah dibaca?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Tandai Dibaca',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;

            // Optimistic update di memori & tampilan langsung
            allConversations.forEach(c => { c.unread_count = 0; });
            renderConversationsList();

            $.ajax({
                url: BASEURL + '/historywaweb/markAllAsRead',
                type: 'POST',
                data: { device_id: deviceId },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Selesai!',
                            text: 'Semua pesan berhasil ditandai sebagai telah dibaca.',
                            timer: 1300,
                            showConfirmButton: false
                        });
                        loadConversations(true);
                    } else {
                        Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                        loadConversations();
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Terjadi kesalahan koneksi ke server.', 'error');
                    loadConversations();
                }
            });
        });
    });

    // ─── EVENT HANDLERS & NAVIGATION ──────────────────────────────────────────
    // Klik Kontak dari Daftar
    $(document).on('click', '.chat-contact-item', function(e) {
        e.preventDefault();
        const item = $(this);
        const deviceId    = parseInt(item.attr('data-device-id')) || 0;
        const contact     = String(item.attr('data-contact') || '').trim();
        const display     = String(item.attr('data-display') || contact).trim();
        const devName     = String(item.attr('data-device-name') || '').trim();
        const devPhone    = String(item.attr('data-device-phone') || '').trim();
        const avatarColor = String(item.attr('data-avatar-color') || 'bg-emerald-600').trim();
        const avatarText  = String(item.attr('data-avatar-text') || '').trim();

        if (!contact) return;
        openConversation(deviceId, contact, display, devName, devPhone, avatarColor, avatarText);
    });

    // Tombol Back di Mobile
    $('#btn-back-to-list').on('click', function() {
        $('#waweb-main-container').removeClass('waweb-mobile-chat-open');
        $('#waweb-right-pane').addClass('hidden md:flex');
        $('#waweb-left-pane').removeClass('hidden');
    });

    // Filter Device Change
    $('#waweb-device-filter').on('change', function() {
        const label = $(this).find('option:selected').text().trim();
        $('#label-active-device').text(label.replace(/^[🟢🔴🌐]\s*/, ''));
        loadConversations();
    });

    // Filter Pills Change (Semua, Masuk, Belum Dibaca)
    $('.waweb-filter-pill').on('click', function() {
        $('.waweb-filter-pill').removeClass('bg-emerald-100 text-emerald-800').addClass('bg-gray-100 text-gray-600');
        $(this).removeClass('bg-gray-100 text-gray-600').addClass('bg-emerald-100 text-emerald-800');
        currentFilter = $(this).data('filter');
        renderConversationsList();
    });

    // Search Input Typing
    $('#waweb-search-input').on('input', function() {
        const val = $(this).val().trim();
        if (val) {
            $('#btn-clear-search').removeClass('hidden');
        } else {
            $('#btn-clear-search').addClass('hidden');
        }
        renderConversationsList();
    });

    // Clear Search Button
    $('#btn-clear-search').on('click', function() {
        $('#waweb-search-input').val('');
        $(this).addClass('hidden');
        renderConversationsList();
    });

    // Manual Reload
    $('#btn-manual-reload, #btn-refresh-chat').on('click', function() {
        loadConversations();
        if (activeConversation) {
            loadMessages(activeConversation.device_id, activeConversation.contact_phone, false);
        }
    });

    // Copy Phone Number
    $('#btn-copy-phone').on('click', function() {
        if (!activeConversation) return;
        const clean = activeConversation.contact_phone.replace(/[^0-9]/g, '');
        navigator.clipboard.writeText(clean).then(() => {
            Swal.fire({ icon: 'success', title: 'Tersalin!', text: 'Nomor WhatsApp berhasil disalin ke clipboard.', timer: 1000, showConfirmButton: false });
        });
    });

    // ─── FITUR FULLSCREEN ALA WHATSAPP WEB ───────────────────────────────────
    function setFullscreenMode(enable) {
        isFullscreen = enable;
        const container = $('#waweb-main-container');
        if (enable) {
            container.removeClass('rounded-2xl md:rounded-3xl border h-[calc(100dvh-16rem)] min-h-[380px] md:h-[calc(100vh-12rem)] md:min-h-[580px] max-h-[820px] relative')
                     .addClass('fixed inset-0 z-50 h-screen w-screen max-h-none rounded-none border-0');
            $('#fullscreen-icon-enter').addClass('hidden');
            $('#fullscreen-icon-exit').removeClass('hidden');
        } else {
            container.removeClass('fixed inset-0 z-50 h-screen w-screen max-h-none rounded-none border-0')
                     .addClass('rounded-2xl md:rounded-3xl border h-[calc(100dvh-16rem)] min-h-[380px] md:h-[calc(100vh-12rem)] md:min-h-[580px] max-h-[820px] relative');
            $('#fullscreen-icon-exit').addClass('hidden');
            $('#fullscreen-icon-enter').removeClass('hidden');
        }
    }

    $('#btn-toggle-fullscreen, #btn-toggle-fullscreen-inner').on('click', function() {
        setFullscreenMode(!isFullscreen);
    });

    $(document).on('keydown.wawebEsc', function(e) {
        if (e.key === 'Escape') {
            if (!$('#waweb-lightbox-modal').hasClass('hidden')) {
                closeWaWebLightbox();
            } else if (!$('#waweb-new-chat-modal').hasClass('hidden')) {
                closeNewChatModal();
            } else if (isFullscreen) {
                setFullscreenMode(false);
            }
        }
    });

    // ─── FITUR LAMPIRAN FOTO / FILE & PASTE GAMBAR ────────────────────────────
    function handleSelectedFile(file) {
        if (!file) return;
        if (file.size > 20 * 1024 * 1024) {
            Swal.fire({ icon: 'warning', title: 'File Terlalu Besar', text: 'Ukuran file maksimal 20 MB.' });
            return;
        }
        selectedMediaFile = file;
        $('#chat-media-filename').text(file.name || 'lampiran');
        const kb = file.size / 1024;
        $('#chat-media-filesize').text(kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.round(kb) + ' KB');

        if (file.type && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                $('#chat-media-thumb').attr('src', ev.target.result).removeClass('hidden');
                $('#chat-media-doc-icon').addClass('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            $('#chat-media-thumb').addClass('hidden').attr('src', '');
            $('#chat-media-doc-icon').removeClass('hidden');
        }
        $('#chat-media-preview-bar').removeClass('hidden').addClass('flex');
    }

    function clearSelectedMedia() {
        selectedMediaFile = null;
        $('#chat-media-input').val('');
        $('#chat-media-thumb').attr('src', '').addClass('hidden');
        $('#chat-media-doc-icon').removeClass('hidden');
        $('#chat-media-preview-bar').addClass('hidden').removeClass('flex');
    }

    $('#btn-attach-media').on('click', function() {
        $('#chat-media-input').trigger('click');
    });

    $('#chat-media-input').on('change', function() {
        if (this.files && this.files[0]) {
            handleSelectedFile(this.files[0]);
        }
    });

    $('#btn-remove-media').on('click', clearSelectedMedia);

    // Mendukung Paste Gambar langsung dari clipboard ke kotak pesan (seperti WA Web)
    $('#chat-input-text').on('paste', function(e) {
        const items = (e.originalEvent || e).clipboardData?.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type && items[i].type.indexOf('image') !== -1) {
                const file = items[i].getAsFile();
                if (file) {
                    e.preventDefault();
                    handleSelectedFile(file);
                    break;
                }
            }
        }
    });

    // ─── LIGHTBOX PREVIEW GAMBAR ──────────────────────────────────────────────
    window.openWaWebLightbox = function(url, caption) {
        $('#lightbox-img').attr('src', url);
        $('#lightbox-caption').text(caption || 'Pratinjau Gambar');
        $('#lightbox-download').attr('href', url);
        $('#waweb-lightbox-modal').removeClass('hidden').addClass('flex');
    };

    $(document).on('click', '.waweb-lightbox-trigger', function() {
        const el = $(this);
        openWaWebLightbox(el.attr('data-lightbox-url'), el.attr('data-lightbox-caption'));
    });

    function closeWaWebLightbox() {
        $('#waweb-lightbox-modal').addClass('hidden').removeClass('flex');
        $('#lightbox-img').attr('src', '');
    }

    $('#btn-close-lightbox').on('click', closeWaWebLightbox);
    $('#waweb-lightbox-modal').on('click', function(e) {
        if (e.target === this) closeWaWebLightbox();
    });

    // ─── FITUR TULIS PESAN BARU KE NOMOR TUJUAN ───────────────────────────────
    function normalizePhoneTarget(raw) {
        let digits = String(raw || '').replace(/[^0-9]/g, '');
        if (!digits) return '';
        if (digits.startsWith('0')) {
            digits = '62' + digits.substring(1);
        } else if (digits.startsWith('8') && digits.length >= 9) {
            digits = '62' + digits;
        }
        return digits;
    }

    function formatPhoneDisplay(digits) {
        if (!digits) return '';
        if (digits.startsWith('62')) {
            return '+62 ' + digits.slice(2, 5) + '-' + digits.slice(5, 9) + '-' + digits.slice(9);
        }
        return '+' + digits;
    }

    function openNewChatModal() {
        const filterDev = parseInt($('#waweb-device-filter').val()) || 0;
        if (filterDev > 0 && $(`#new-chat-device-id option[value="${filterDev}"]`).length > 0) {
            $('#new-chat-device-id').val(filterDev);
        }
        $('#new-chat-phone').val('');
        $('#new-chat-message').val('');
        $('#waweb-new-chat-modal').removeClass('hidden').addClass('flex');
        setTimeout(() => $('#new-chat-phone').focus(), 100);
    }

    function closeNewChatModal() {
        $('#waweb-new-chat-modal').addClass('hidden').removeClass('flex');
    }

    $('#btn-open-new-chat, #btn-open-new-chat-top').on('click', openNewChatModal);
    $('#btn-close-new-chat').on('click', closeNewChatModal);
    $('#waweb-new-chat-modal').on('click', function(e) {
        if (e.target === this) closeNewChatModal();
    });

    function openTargetChatRoom(deviceId, cleanPhone) {
        const opt = $(`#new-chat-device-id option[value="${deviceId}"]`);
        const devName = opt.attr('data-name') || ('Device #' + deviceId);
        const devPhone = opt.attr('data-phone') || '';
        const avatarText = cleanPhone.length >= 2 ? cleanPhone.slice(-2) : 'WA';
        closeNewChatModal();
        openConversation(deviceId, cleanPhone, formatPhoneDisplay(cleanPhone), devName, devPhone, 'bg-emerald-600', avatarText);
    }

    $('#btn-open-chat-room').on('click', function() {
        const deviceId = parseInt($('#new-chat-device-id').val()) || 0;
        const cleanPhone = normalizePhoneTarget($('#new-chat-phone').val());
        if (!deviceId) {
            Swal.fire({ icon: 'warning', title: 'Pilih Device', text: 'Silakan pilih device WhatsApp pengirim terlebih dahulu.' });
            return;
        }
        if (!cleanPhone || cleanPhone.length < 8) {
            Swal.fire({ icon: 'warning', title: 'Nomor Tidak Valid', text: 'Masukkan nomor WhatsApp tujuan yang valid.' });
            return;
        }
        openTargetChatRoom(deviceId, cleanPhone);
    });

    $('#form-new-chat').on('submit', function(e) {
        e.preventDefault();
        const deviceId = parseInt($('#new-chat-device-id').val()) || 0;
        const cleanPhone = normalizePhoneTarget($('#new-chat-phone').val());
        const msgText = $('#new-chat-message').val().trim();

        if (!deviceId) {
            Swal.fire({ icon: 'warning', title: 'Pilih Device', text: 'Silakan pilih device WhatsApp pengirim terlebih dahulu.' });
            return;
        }
        if (!cleanPhone || cleanPhone.length < 8) {
            Swal.fire({ icon: 'warning', title: 'Nomor Tidak Valid', text: 'Masukkan nomor WhatsApp tujuan yang valid.' });
            return;
        }

        if (!msgText) {
            openTargetChatRoom(deviceId, cleanPhone);
            return;
        }

        const btn = $('#btn-send-new-chat').prop('disabled', true).text('Mengirim...');
        $.ajax({
            url: BASEURL + '/historywaweb/sendMessage',
            type: 'POST',
            data: { device_id: deviceId, contact: cleanPhone, message: msgText },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    openTargetChatRoom(deviceId, cleanPhone);
                    loadConversations(true);
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Kirim!', text: res.message || 'Gagal mengirim pesan.' });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan koneksi saat mengirim pesan.' });
            },
            complete: function() {
                btn.prop('disabled', false).text('Kirim Pesan');
            }
        });
    });

    // ─── UTILITY HELPERS ──────────────────────────────────────────────────────
    function scrollToBottom() {
        const el = document.getElementById('waweb-messages-container');
        if (el) {
            el.scrollTop = el.scrollHeight;
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatWhatsAppText(text) {
        if (!text) return '';
        let escaped = escapeHtml(text);

        // 1. Simpan URL ke token khusus bebas karakter markdown agar tidak tertabrak regex (*, _, ~)
        const urlTokens = [];
        escaped = escaped.replace(/(https?:\/\/[^\s<]+)/g, function(match) {
            const token = '@@@WAURLTOKEN' + urlTokens.length + '@@@';
            urlTokens.push(match);
            return token;
        });

        // 2. Monospace ```kode```
        escaped = escaped.replace(/```([^`]+)```/g, '<code class="bg-black/5 px-1 py-0.5 rounded font-mono text-[11px]">$1</code>');

        // 3. Bold *teks* (support nested di dalam _* atau ~*)
        escaped = escaped.replace(/(^|[\s\(\[\{>_~*])\*([^\s\*].*?[^\s\*]|\S)\*(?=[\s\)\]\}<.,!?:;_~*]|$)/g, '$1<strong class="font-bold">$2</strong>');

        // 4. Italic _teks_ (support nested di dalam *_ atau ~_)
        escaped = escaped.replace(/(^|[\s\(\[\{>*~_])_([^\s_].*?[^\s_]|\S)_(?=[\s\)\]\}<.,!?:;*~_]|$)/g, '$1<em class="italic">$2</em>');

        // 5. Strike ~teks~
        escaped = escaped.replace(/(^|[\s\(\[\{>*_~])~([^\s~].*?[^\s~]|\S)~(?=[\s\)\]\}<.,!?:;*_~]|$)/g, '$1<del class="line-through">$2</del>');

        // 6. Kembalikan URL tokens menjadi elemen <a> asli WhatsApp Web
        urlTokens.forEach((url, i) => {
            const token = '@@@WAURLTOKEN' + i + '@@@';
            const linkHtml = `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-emerald-700 underline hover:text-emerald-900 break-all">${url}</a>`;
            escaped = escaped.split(token).join(linkHtml);
        });

        return escaped;
    }

    // ─── STATUS & TOGGLE BOT AI PER KONTAK ──────────────────────────────────
    function renderContactAiStatus(aiStatus) {
        const btn = $('#btn-toggle-contact-ai');
        if (!aiStatus || !activeConversation) {
            btn.addClass('hidden').removeClass('flex');
            return;
        }

        currentContactAiStatus = aiStatus;
        const sig = JSON.stringify({
            e: !!aiStatus.ai_enabled,
            m: !!aiStatus.is_muted,
            u: aiStatus.muted_until_display || '',
            d: aiStatus.reactivate_label || ''
        });
        if (sig === lastAiStatusSignature) {
            return;
        }
        lastAiStatusSignature = sig;

        const dot = $('#ai-status-dot');
        const label = $('#ai-status-label');

        btn.removeClass('hidden bg-gray-100 bg-emerald-50 bg-amber-50 hover:bg-emerald-100 hover:bg-emerald-50 text-gray-500 text-emerald-700 text-amber-800 hover:text-emerald-700 border-gray-200 border-emerald-200 border-amber-300 hover:border-emerald-300 cursor-default').addClass('flex');
        dot.removeClass('bg-gray-400 bg-emerald-500 bg-amber-500 animate-pulse');

        if (!aiStatus.ai_enabled) {
            btn.addClass('bg-gray-100 hover:bg-purple-50 text-gray-600 hover:text-purple-700 border-gray-200 hover:border-purple-200');
            btn.attr('title', 'Bot AI pada device ini sedang OFF. Klik untuk membuka Pengaturan AI device.');
            dot.addClass('bg-gray-400');
            label.html('<span>AI Device OFF</span><span class="inline text-[10px] font-semibold text-purple-600">• Aktifkan</span>');
            return;
        }

        if (aiStatus.is_muted) {
            const untilText = aiStatus.muted_until_display
                ? (aiStatus.muted_until_display === 'Manual' ? 'Manual' : 's/d ' + escapeHtml(aiStatus.muted_until_display))
                : escapeHtml(aiStatus.reactivate_label || 'Sesuai Template');
            btn.addClass('bg-amber-50 hover:bg-emerald-50 text-amber-800 hover:text-emerald-700 border-amber-300 hover:border-emerald-300');
            btn.attr('title', `Mode Admin: Bot AI mati sementara (${untilText}, aturan AI Template: ${aiStatus.reactivate_label}). Klik untuk aktifkan kembali sekarang.`);
            dot.addClass('bg-amber-500');
            label.html(`<span>AI Mati</span><span class="hidden sm:inline font-semibold text-amber-700">(${untilText})</span><span class="ml-0.5 px-1.5 py-0.5 rounded-md bg-emerald-600 text-white text-[10px]">Hidupkan</span>`);
        } else {
            btn.addClass('bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200');
            btn.attr('title', `Bot AI aktif membalas otomatis kontak ini. Klik untuk matikan sementara (durasi auto-aktif kembali: ${aiStatus.reactivate_label}).`);
            dot.addClass('bg-emerald-500 animate-pulse');
            label.html(`<span>AI Aktif</span><span class="hidden lg:inline text-[10px] font-normal text-emerald-600">• Matikan</span>`);
        }
    }

    $('#btn-toggle-contact-ai').on('click', function() {
        if (isTogglingAi || !activeConversation || !currentContactAiStatus) return;

        if (!currentContactAiStatus.ai_enabled) {
            const devIdForAi = activeConversation.device_id;
            const devNameForAi = activeConversation.device_name || ('Device #' + devIdForAi);
            Swal.fire({
                icon: 'info',
                title: 'AI Device Sedang Nonaktif',
                text: `Fitur AI Auto-Reply untuk device "${devNameForAi}" belum diaktifkan. Klik tombol di bawah untuk langsung menuju halaman Pengaturan AI device tersebut.`,
                showCancelButton: true,
                confirmButtonColor: '#7c3aed',
                confirmButtonText: 'Aktifkan Menu AI',
                cancelButtonText: 'Tutup'
            }).then(function(result) {
                if (!result.isConfirmed) return;
                const targetUrl = BASEURL + '/device?open_ai=' + encodeURIComponent(devIdForAi);
                if (typeof window.loadPage === 'function') {
                    window.loadPage(targetUrl, true);
                } else {
                    window.location.href = targetUrl;
                }
            });
            return;
        }

        const targetAction = currentContactAiStatus.is_muted ? 'on' : 'off';
        const btn = $(this);
        isTogglingAi = true;
        btn.prop('disabled', true).addClass('opacity-70');

        $.ajax({
            url: BASEURL + '/historywaweb/toggleContactAi',
            type: 'POST',
            data: {
                device_id: activeConversation.device_id,
                contact: activeConversation.contact_phone,
                action: targetAction
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    lastAiStatusSignature = '';
                    if (res.ai_status) {
                        renderContactAiStatus(res.ai_status);
                    }
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2600,
                        timerProgressBar: true
                    });
                    if (res.auto_replied) {
                        loadMessages(activeConversation.device_id, activeConversation.contact_phone, true);
                        loadConversations(true);
                    }
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal Mengubah Status AI', text: res.message || 'Terjadi kesalahan.' });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Gagal terhubung ke server untuk mengubah status AI.' });
            },
            complete: function() {
                isTogglingAi = false;
                btn.prop('disabled', false).removeClass('opacity-70');
            }
        });
    });

    // Jalankan inisialisasi
    initWaWeb();

})();
</script>
