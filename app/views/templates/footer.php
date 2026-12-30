        </main>

        <!-- Android-style Mobile Bottom Navigation Bar -->
        <?php
            $curUrlBot = strtolower($_GET['url'] ?? '');
            $curSegBot = explode('/', trim($curUrlBot, '/'))[0];
            if (empty($curSegBot)) {
                $reqUriBot = strtolower($_SERVER['REQUEST_URI'] ?? '');
                if (strpos($reqUriBot, '/historywaweb') !== false) $curSegBot = 'historywaweb';
                elseif (strpos($reqUriBot, '/device') !== false) $curSegBot = 'device';
                elseif (strpos($reqUriBot, '/broadcast') !== false) $curSegBot = 'broadcast';
                elseif (strpos($reqUriBot, '/dashboard') !== false || strpos($reqUriBot, '/auth') === false) $curSegBot = 'dashboard';
            }
        ?>
        <style>
            #mobileBottomNav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 15;
                display: grid;
                grid-template-columns: repeat(5, minmax(0, 1fr));
                align-items: center;
                background: rgba(255, 255, 255, 0.97);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border-top: 1px solid #e5e7eb;
                box-shadow: 0 -4px 20px -6px rgba(0, 0, 0, 0.1);
                padding: 6px 4px max(8px, env(safe-area-inset-bottom));
            }
            @media (min-width: 768px) {
                #mobileBottomNav { display: none !important; }
            }
        </style>
        <nav id="mobileBottomNav" class="md:hidden">
            <a href="<?= BASEURL; ?>/dashboard" data-target="dashboard" class="mobile-nav-link flex flex-col items-center justify-center gap-0.5 py-1 rounded-xl transition active:scale-95 <?= $curSegBot === 'dashboard' ? 'text-emerald-600 font-bold' : 'text-gray-500 font-medium hover:text-gray-800' ?>">
                <span class="mobile-nav-pill px-3 py-0.5 rounded-full transition <?= $curSegBot === 'dashboard' ? 'bg-emerald-50' : '' ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </span>
                <span class="text-[10px] leading-tight">Home</span>
            </a>

            <a href="<?= BASEURL; ?>/historywaweb" data-target="historywaweb" class="mobile-nav-link flex flex-col items-center justify-center gap-0.5 py-1 rounded-xl transition active:scale-95 <?= $curSegBot === 'historywaweb' ? 'text-emerald-600 font-bold' : 'text-gray-500 font-medium hover:text-gray-800' ?>">
                <span class="mobile-nav-pill px-3 py-0.5 rounded-full transition <?= $curSegBot === 'historywaweb' ? 'bg-emerald-50' : '' ?>">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0012.04 2zm0 18.06c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.12 8.12 0 01-1.25-4.29c0-4.5 3.66-8.16 8.16-8.16 2.18 0 4.23.85 5.77 2.39a8.11 8.11 0 012.4 5.77c-.01 4.5-3.67 8.15-8.17 8.15z"/></svg>
                </span>
                <span class="text-[10px] leading-tight">WA Web</span>
            </a>

            <a href="<?= BASEURL; ?>/device" data-target="device" class="mobile-nav-link flex flex-col items-center justify-center gap-0.5 py-1 rounded-xl transition active:scale-95 <?= $curSegBot === 'device' ? 'text-emerald-600 font-bold' : 'text-gray-500 font-medium hover:text-gray-800' ?>">
                <span class="mobile-nav-pill px-3 py-0.5 rounded-full transition <?= $curSegBot === 'device' ? 'bg-emerald-50' : '' ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                </span>
                <span class="text-[10px] leading-tight">Device</span>
            </a>

            <a href="<?= BASEURL; ?>/broadcast" data-target="broadcast" class="mobile-nav-link flex flex-col items-center justify-center gap-0.5 py-1 rounded-xl transition active:scale-95 <?= $curSegBot === 'broadcast' ? 'text-emerald-600 font-bold' : 'text-gray-500 font-medium hover:text-gray-800' ?>">
                <span class="mobile-nav-pill px-3 py-0.5 rounded-full transition <?= $curSegBot === 'broadcast' ? 'bg-emerald-50' : '' ?>">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                </span>
                <span class="text-[10px] leading-tight">Broadcast</span>
            </a>

            <button type="button" id="mobileBottomMenuBtn" class="flex flex-col items-center justify-center gap-0.5 py-1 rounded-xl text-gray-500 font-medium hover:text-emerald-600 transition active:scale-95">
                <span class="px-3 py-0.5 rounded-full">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </span>
                <span class="text-[10px] leading-tight">Menu</span>
            </button>
        </nav>
    </div>

    <!-- Main AJAX Engine JS with Cache Buster -->
    <script src="<?= BASEURL; ?>/js/main.js?v=2.9.1"></script>
</body>
</html>
