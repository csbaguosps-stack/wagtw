    <!-- Sidebar Overlay for Mobile -->
    <div id="mobileSidebarOverlay" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-20 hidden md:hidden transition-opacity"></div>
    
    <!-- Sidebar -->
    <?php
        $sidebarLogo = !empty($data['app_logo']) ? BASEURL . '/uploads/branding/' . $data['app_logo'] : '';
        $sidebarAppName = !empty($data['app_name']) ? htmlspecialchars($data['app_name']) : 'WAGTW Gateway';

        // Detect current active menu from URL or Request URI
        $currentUrl = strtolower($_GET['url'] ?? '');
        $currentSegment = explode('/', trim($currentUrl, '/'))[0];
        if (empty($currentSegment)) {
            $reqUri = strtolower($_SERVER['REQUEST_URI'] ?? '');
            if (strpos($reqUri, '/device') !== false) $currentSegment = 'device';
            elseif (strpos($reqUri, '/autoreply') !== false) $currentSegment = 'autoreply';
            elseif (strpos($reqUri, '/broadcast') !== false) $currentSegment = 'broadcast';
            elseif (strpos($reqUri, '/historywaweb') !== false) $currentSegment = 'historywaweb';
            elseif (strpos($reqUri, '/messagehistory') !== false) $currentSegment = 'messagehistory';
            elseif (strpos($reqUri, '/webhook') !== false) $currentSegment = 'webhook';
            elseif (strpos($reqUri, '/aiserver') !== false) $currentSegment = 'aiserver';
            elseif (strpos($reqUri, '/aitemplate') !== false) $currentSegment = 'aitemplate';
            elseif (strpos($reqUri, '/backup') !== false) $currentSegment = 'backup';
            elseif (strpos($reqUri, '/setting') !== false) $currentSegment = 'setting';
            else $currentSegment = 'dashboard';
        }
    ?>
    <aside id="mainSidebar" class="w-64 bg-white border-r border-gray-100 flex flex-col shadow-lg md:shadow-sm fixed md:relative inset-y-0 left-0 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out z-30">
        <div class="h-16 flex items-center justify-between px-5 border-b border-gray-100">
            <div class="flex items-center gap-2.5 min-w-0">
                <?php if ($sidebarLogo): ?>
                    <img src="<?= $sidebarLogo ?>" alt="Logo" class="w-8 h-8 rounded-lg object-contain shrink-0">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-emerald-500 to-teal-500 flex items-center justify-center text-white font-black text-sm shrink-0 shadow-sm">
                        W
                    </div>
                <?php endif; ?>
                <span class="text-base font-bold bg-clip-text text-transparent bg-gradient-to-r from-emerald-600 to-teal-600 truncate"><?= $sidebarAppName ?></span>
            </div>
            <button id="closeSidebarBtn" class="md:hidden text-gray-400 hover:text-gray-600 focus:outline-none shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-1">
            <!-- Utama -->
            <div class="px-3 pt-1 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 select-none">Utama</div>
            <?php $isDash = ($currentSegment === 'dashboard'); ?>
            <a href="<?= BASEURL; ?>/dashboard" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isDash ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="dashboard">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="truncate">Dashboard</span>
            </a>

            <?php $isWaWeb = ($currentSegment === 'historywaweb'); ?>
            <a href="<?= BASEURL; ?>/historywaweb" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isWaWeb ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="historywaweb">
                <svg class="w-[18px] h-[18px] shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm0 18.06c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.12 8.12 0 01-1.25-4.29c0-4.5 3.66-8.16 8.16-8.16 2.18 0 4.23.85 5.77 2.39a8.11 8.11 0 012.4 5.77c-.01 4.5-3.67 8.15-8.17 8.15zm4.47-6.1c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.39-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43s-.56-1.34-.76-1.84c-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.84-.86 2.05 0 1.21.88 2.38 1 2.55.12.17 1.73 2.65 4.2 3.71.59.25 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.15-1.18-.07-.12-.23-.19-.48-.31z"/>
                </svg>
                <span class="truncate">History WA Web</span>
                <span class="ml-auto shrink-0 text-[9px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.5 rounded uppercase tracking-wide">Web</span>
            </a>

            <!-- WhatsApp & Kampanye -->
            <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 select-none">WhatsApp &amp; Pesan</div>
            <?php $isDev = ($currentSegment === 'device'); ?>
            <a href="<?= BASEURL; ?>/device" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isDev ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="device">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span class="truncate">Devices</span>
            </a>

            <?php $isAuto = ($currentSegment === 'autoreply'); ?>
            <a href="<?= BASEURL; ?>/autoreply" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isAuto ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="autoreply">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <span class="truncate">Autoreply</span>
            </a>

            <?php $isBroad = ($currentSegment === 'broadcast'); ?>
            <a href="<?= BASEURL; ?>/broadcast" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isBroad ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="broadcast">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                <span class="truncate">Broadcast</span>
            </a>

            <?php $isMsg = ($currentSegment === 'messagehistory'); ?>
            <a href="<?= BASEURL; ?>/messagehistory" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isMsg ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="messagehistory">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                <span class="truncate">Message History</span>
            </a>

            <!-- AI & Integrasi -->
            <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 select-none">AI &amp; Integrasi</div>
            <?php $isAiTpl = ($currentSegment === 'aitemplate'); ?>
            <a href="<?= BASEURL; ?>/aitemplate" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isAiTpl ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="aitemplate">
                <svg class="w-[18px] h-[18px] shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                <span class="truncate">Template AI WA</span>
                <span class="ml-auto shrink-0 text-[9px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.5 rounded uppercase tracking-wide">Baru</span>
            </a>

            <?php $isHook = ($currentSegment === 'webhook'); ?>
            <a href="<?= BASEURL; ?>/webhook" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isHook ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="webhook">
                <svg class="w-[18px] h-[18px] shrink-0 text-cyan-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <span class="truncate">Panduan Webhook</span>
                <span class="ml-auto shrink-0 text-[9px] bg-cyan-100 text-cyan-700 font-bold px-1.5 py-0.5 rounded uppercase tracking-wide">API</span>
            </a>

            <!-- Sistem -->
            <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 select-none">Sistem</div>
            <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['super_admin', 'admin'], true)): ?>
            <?php $isBackup = ($currentSegment === 'backup'); ?>
            <a href="<?= BASEURL; ?>/backup" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isBackup ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="backup">
                <svg class="w-[18px] h-[18px] shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span class="truncate">Backup Chat</span>
                <span class="ml-auto shrink-0 text-[9px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.5 rounded uppercase tracking-wide">Admin</span>
            </a>
            <?php endif; ?>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
            <?php $isAi = ($currentSegment === 'aiserver'); ?>
            <a href="<?= BASEURL; ?>/aiserver" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isAi ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="aiserver">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17H3a2 2 0 01-2-2V5a2 2 0 012-2h16a2 2 0 012 2v10a2 2 0 01-2 2h-2m-4-8h.01M9 9h.01M15 9h.01"/>
                </svg>
                <span class="truncate">Server AI</span>
            </a>
            <?php endif; ?>
            
            <?php $isSet = ($currentSegment === 'setting'); ?>
            <a href="<?= BASEURL; ?>/setting" class="nav-link flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition <?= $isSet ? 'bg-emerald-50 text-emerald-700 font-semibold active-nav' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium' ?>" data-target="setting">
                <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="truncate">Pengaturan</span>
            </a>

            <!-- Install & Uninstall Aplikasi (PWA) -->
            <button type="button" id="btnInstallAppMenu" onclick="if(window.triggerPwaInstall) window.triggerPwaInstall()" class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] transition text-indigo-700 bg-indigo-50/70 hover:bg-indigo-100 font-semibold cursor-pointer text-left">
                <svg class="w-[18px] h-[18px] shrink-0 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span class="truncate" id="installAppMenuText">Install Aplikasi</span>
                <span id="installAppMenuBadge" class="ml-auto shrink-0 text-[9px] bg-indigo-600 text-white font-bold px-1.5 py-0.5 rounded uppercase tracking-wide">App</span>
            </button>
            <button type="button" id="btnUninstallAppMenu" onclick="if(window.triggerPwaUninstall) window.triggerPwaUninstall()" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-[12.5px] transition text-rose-700 bg-rose-50/70 hover:bg-rose-100 font-semibold cursor-pointer text-left">
                <svg class="w-[18px] h-[18px] shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span class="truncate">Uninstall Aplikasi</span>
            </button>
        </nav>
        <div class="p-4 border-t border-gray-100 bg-gray-50/50">
            <a href="<?= BASEURL; ?>/auth/logout" class="flex items-center px-4 py-2.5 text-red-600 hover:bg-red-100 rounded-xl transition font-medium">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Logout
            </a>
            <div class="mt-2.5 text-center">
                <span class="text-[10px] text-gray-400 font-medium tracking-tight">Coding by <a href="mailto:cs.baguosps@gmail.com" class="text-gray-500 hover:text-emerald-600 transition">cs.baguosps@gmail.com</a></span>
            </div>
        </div>
    </aside>
    
    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col overflow-hidden w-full relative bg-[#F8FAFC]">
        <!-- Topbar (Disembunyikan di mobile karena sudah ada bottom navigation bar) -->
        <header class="h-16 bg-white/80 backdrop-blur-md border-b border-gray-100 hidden md:flex items-center justify-between px-6 z-10 sticky top-0">
            <div class="flex items-center">
                <button id="openSidebarBtn" class="md:hidden text-gray-500 hover:text-emerald-500 focus:outline-none transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-xl font-bold text-gray-800 ml-4 md:ml-0 tracking-tight" id="pageTitle"><?= $data['title']; ?></h1>
            </div>
            <div class="flex items-center gap-3">
                <!-- Live Auto-Reload Badge & Sound Toggle -->
                <div class="hidden sm:flex items-center gap-2">
                    <button id="toggleNotificationSound" class="p-2 rounded-xl text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 transition-colors" title="Toggle Suara Notifikasi Pesan">
                        <svg id="soundIconOn" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/></svg>
                        <svg id="soundIconOff" class="w-5 h-5 text-gray-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"/></svg>
                    </button>
                    <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/60" title="Sistem otomatis memuat pesan & pembaruan baru via AJAX tanpa reload browser">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-live-pulse"></span>
                        <span class="text-xs font-bold text-emerald-700">Live Auto-Update</span>
                    </div>
                </div>

                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-bold text-gray-700"><?= htmlspecialchars($_SESSION['name'] ?? 'Pengguna') ?></span>
                    <?php 
                        $roleLbl = 'User'; $roleColor = 'bg-gray-100 text-gray-700';
                        if(isset($_SESSION['role'])) {
                            if($_SESSION['role'] === 'super_admin') { $roleLbl = 'Super Admin'; $roleColor = 'bg-red-50 text-red-600'; }
                            else if($_SESSION['role'] === 'admin') { $roleLbl = 'Admin'; $roleColor = 'bg-emerald-50 text-emerald-600'; }
                        }
                    ?>
                    <span class="text-[10px] uppercase font-bold tracking-wider shadow-sm px-2 py-0.5 rounded-md <?= $roleColor ?>"><?= $roleLbl ?></span>
                </div>
                
                <?php if(!empty($_SESSION['profile_picture'])): ?>
                <div class="w-10 h-10 rounded-full shadow-md border-2 border-white overflow-hidden bg-white">
                    <img src="<?= BASEURL ?>/uploads/profiles/<?= $_SESSION['profile_picture'] ?>" class="w-full h-full object-cover">
                </div>
                <?php else: ?>
                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-blue-400 to-indigo-500 flex justify-center items-center text-white font-bold shadow-md border-2 border-white">
                    <?= substr($_SESSION['name'] ?? 'A', 0, 1); ?>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <!-- Main View / AJAX Container -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 pb-24 md:p-6 lg:p-8 w-full" id="ajaxContentProvider">
