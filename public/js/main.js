/**
 * WAGTW - AJAX SPA Engine & UI Handler
 * 
 * Coding by: cs.baguosps@gmail.com
 * Copyright (c) 2024-2026. All rights reserved.
 */

$(document).ready(function() {
    $.ajaxSetup({ headers: { 'X-Requested-With': 'XMLHttpRequest' } });

    // --- Global Top Progress Bar Helpers ---
    function showProgress() {
        $('#topProgressBar').css({ opacity: 1, width: '30%', transition: 'width 0.4s ease' });
        setTimeout(() => {
            if ($('#topProgressBar').css('opacity') === '1') {
                $('#topProgressBar').css({ width: '70%', transition: 'width 2s ease' });
            }
        }, 400);
    }
    
    function hideProgress() {
        $('#topProgressBar').css({ width: '100%', transition: 'width 0.2s ease' });
        setTimeout(() => {
            $('#topProgressBar').css({ opacity: 0, transition: 'opacity 0.3s ease' });
            setTimeout(() => { $('#topProgressBar').css({ width: '0%' }); }, 300);
        }, 200);
    }

    // --- Global Interval Manager to prevent ghost timers between SPA views ---
    window.appIntervals = window.appIntervals || [];
    window.registerInterval = function(fn, ms) {
        const id = setInterval(fn, ms);
        window.appIntervals.push(id);
        return id;
    };
    window.clearAppIntervals = function() {
        if (window.appIntervals && Array.isArray(window.appIntervals)) {
            window.appIntervals.forEach(t => clearInterval(t));
            window.appIntervals = [];
        }
    };

    // --- Helper to Normalize Relative & Subdirectory URLs ---
    window.normalizeAppUrl = function(url) {
        if (!url) return typeof BASEURL !== 'undefined' ? BASEURL : '';
        if (url.startsWith('http://') || url.startsWith('https://')) return url;
        
        if (typeof BASEURL !== 'undefined' && BASEURL) {
            const base = BASEURL.replace(/\/+$/, '');
            if (url.startsWith('/')) {
                try {
                    const baseUrlObj = new URL(base);
                    const basePath = baseUrlObj.pathname.replace(/\/+$/, '');
                    if (basePath && url.startsWith(basePath)) {
                        return baseUrlObj.origin + url;
                    }
                } catch(e) {}
                return base + url;
            } else {
                return base + '/' + url;
            }
        }
        return url;
    };

    // --- Global Load Page Helper (SPA Engine) ---
    window.loadPage = function(url, pushState = true) {
        url = window.normalizeAppUrl(url);

        if(url.includes('logout') || url.includes('download') || url.includes('export')) {
            window.location.href = url;
            return;
        }

        // Clear active intervals from prior view
        window.clearAppIntervals();

        showProgress();

        $.ajax({
            url: url,
            type: 'GET',
            data: { ajax: true, _t: Date.now() },
            cache: false,
            success: function(response) {
                hideProgress();
                $('#ajaxContentProvider').html(response).scrollTop(0);
                
                // Immediately force complete Tailwind style re-compilation for newly loaded view
                if (typeof window.refreshTailwind === 'function') {
                    window.refreshTailwind();
                } else if (window.tailwind && typeof window.tailwind.refresh === 'function') {
                    window.tailwind.refresh();
                }

                if(pushState) {
                    window.history.pushState({path: url}, '', url);
                }

                // Auto update Sidebar Active State & Page Title
                updateSidebarActive(url);

                // Dispatch global lifecycle event
                window.dispatchEvent(new CustomEvent('wagtw:page_loaded', { detail: { url: url } }));
            },
            error: function() {
                hideProgress();
                Swal.fire('Error', 'Gagal memuat halaman, coba lagi.', 'error');
            }
        });
    };

    function updateSidebarActive(url) {
        if (!url) url = window.location.href;

        // Clean query strings & hashes & trailing slashes
        const path = url.split('?')[0].split('#')[0].replace(/\/+$/, '');

        let matched = null;
        let longestMatchLength = 0;

        $('.nav-link').each(function() {
            const linkHref = $(this).attr('href');
            if (!linkHref) return;
            const linkPath = linkHref.split('?')[0].split('#')[0].replace(/\/+$/, '');
            const target = $(this).data('target');

            if (path === linkPath || path.startsWith(linkPath + '/')) {
                if (linkPath.length > longestMatchLength) {
                    matched = $(this);
                    longestMatchLength = linkPath.length;
                }
            } else if (target && (path.endsWith('/' + target) || path.includes('/' + target + '/'))) {
                if (!matched) matched = $(this);
            }
        });

        // Fallback to dashboard if at root
        if (!matched && (path === (typeof BASEURL !== 'undefined' ? BASEURL.replace(/\/+$/, '') : '') || path.endsWith('/public') || path.endsWith('/wagtw') || path.endsWith('/'))) {
            matched = $('.nav-link[data-target="dashboard"]');
        }

        if (matched && matched.length) {
            // Remove active classes from all links
            $('.nav-link')
                .removeClass('bg-emerald-50 text-emerald-700 font-semibold active-nav bg-gray-100 text-gray-700')
                .addClass('text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium');

            // Set emerald active styling for matched link
            matched
                .removeClass('text-gray-600 hover:bg-gray-50 hover:text-gray-900 font-medium')
                .addClass('bg-emerald-50 text-emerald-700 font-semibold active-nav');

            // Update active state on Android bottom navigation bar
            const activeTarget = matched.data('target');
            $('.mobile-nav-link')
                .removeClass('text-emerald-600 font-bold')
                .addClass('text-gray-500 font-medium');
            $('.mobile-nav-link .mobile-nav-pill').removeClass('bg-emerald-50');
            if (activeTarget) {
                const mobMatch = $(`.mobile-nav-link[data-target="${activeTarget}"]`);
                mobMatch
                    .removeClass('text-gray-500 font-medium')
                    .addClass('text-emerald-600 font-bold');
                mobMatch.find('.mobile-nav-pill').addClass('bg-emerald-50');
            }

            // Update Header Title from link text if appropriate
            const text = matched.contents().filter(function() {
                return this.nodeType === 3;
            }).text().trim();
            if (text && $('#pageTitle').length) {
                const currentTitle = $('#pageTitle').text().trim();
                if (!currentTitle || currentTitle.toLowerCase().includes(text.toLowerCase())) {
                    $('#pageTitle').text(text);
                }
            }
        }
    }

    // Handle Login Submit
    $(document).on('submit', '#formLogin', function(e) {
        e.preventDefault();
        const btn = $('#btnLogin');
        const loader = $('#btnLoader');
        const btnText = btn.find('span');

        btn.prop('disabled', true);
        btnText.text('Memproses...');
        loader.removeClass('hidden');

        $.ajax({
            url: BASEURL + '/auth/doLogin',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message, showConfirmButton: false, timer: 1500 })
                    .then(() => { window.location.href = response.redirect; });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: response.message });
                    btn.prop('disabled', false); btnText.text('Sign In'); loader.addClass('hidden');
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error!', text: 'Terjadi kesalahan sistem.' });
                btn.prop('disabled', false); btnText.text('Sign In'); loader.addClass('hidden');
            }
        });
    });

    // Handle SPA Navigation for ALL local links
    $(document).on('click', 'a', function(e) {
        const url = $(this).attr('href');
        
        // Ignore links without href, anchors, javascript, opens in new tab, download attribute, or download/export URLs
        if (!url || url.startsWith('#') || url.startsWith('javascript:') || $(this).attr('target') === '_blank' || typeof $(this).attr('data-no-ajax') !== 'undefined' || typeof $(this).attr('download') !== 'undefined' || $(this).is('[download]') || url.includes('download') || url.includes('export')) {
            return;
        }
        
        // Ignore external domain links
        const domainURL = url.toLowerCase();
        if (domainURL.startsWith('http') && !domainURL.includes(BASEURL.toLowerCase())) {
            return;
        }

        e.preventDefault();

        // Chat halaman butuh full page load agar SPA engine-nya bisa init dengan benar
        const cleanUrl = url.split('?')[0].replace(/\/$/, '');
        const isChat = cleanUrl.endsWith('/chat') || url.includes('/chat?');
        if (isChat) {
            window.location.href = url;
            return;
        }

        loadPage(url);
    });

    // Handle Browser Back Button for SPA
    window.addEventListener('popstate', function(e) {
        if(e.state && e.state.path) {
            loadPage(e.state.path, false);
        } else {
            // Default load current location if no state
            loadPage(window.location.pathname, false);
        }
    });

    // --- Global Reload Current Page Helper ---
    window.reloadCurrentPage = function() {
        if (typeof window.loadPage === 'function') {
            window.loadPage(window.location.href, false);
        } else {
            location.reload();
        }
    };

    // --- Audio Notification Synthesizer (Web Audio API) ---
    let soundEnabled = localStorage.getItem('wagtw_sound_enabled') !== 'false';
    function updateSoundButton() {
        if (soundEnabled) {
            $('#soundIconOn').removeClass('hidden');
            $('#soundIconOff').addClass('hidden');
        } else {
            $('#soundIconOn').addClass('hidden');
            $('#soundIconOff').removeClass('hidden');
        }
    }
    $(document).on('click', '#toggleNotificationSound', function() {
        soundEnabled = !soundEnabled;
        localStorage.setItem('wagtw_sound_enabled', soundEnabled);
        updateSoundButton();
        if (soundEnabled) playNotificationSound();
    });
    updateSoundButton();

    function playNotificationSound() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1320, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) {}
    }
    window.playNotificationSound = playNotificationSound;

    // --- Live Toast Notification Engine ---
    window.showLiveToast = function(title, message, type = 'info') {
        const id = 'toast_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
        const iconBg = type === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-blue-100 text-blue-600';
        const toastHtml = `
            <div id="${id}" class="wagtw-toast bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border border-gray-100 p-4 flex items-start gap-3 transition-all">
                <div class="p-2 rounded-xl ${iconBg} shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                        <h5 class="text-xs font-bold text-gray-800 tracking-tight truncate">${title}</h5>
                        <span class="text-[10px] text-gray-400">Baru saja</span>
                    </div>
                    <p class="text-xs text-gray-600 mt-1 line-clamp-2 leading-relaxed">${message}</p>
                </div>
                <button onclick="$('#${id}').removeClass('show'); setTimeout(() => $('#${id}').remove(), 350);" class="text-gray-400 hover:text-gray-600 p-1 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        `;
        $('#wagtwToastContainer').prepend(toastHtml);
        setTimeout(() => { $(`#${id}`).addClass('show'); }, 30);
        setTimeout(() => {
            $(`#${id}`).removeClass('show');
            setTimeout(() => { $(`#${id}`).remove(); }, 400);
        }, 5000);
    };

    // --- Background Live Message Poller ---
    let lastKnownMsgId = 0;
    let isPolling = false;

    // Inisialisasi ID pesan terakhir
    $.get(BASEURL + '/messagehistory/check_new', function(res) {
        if (res && res.latest_id) {
            lastKnownMsgId = res.latest_id;
        }
    });

    function pollNewMessages() {
        if (isPolling) return;
        isPolling = true;

        $.ajax({
            url: BASEURL + '/messagehistory/check_new',
            type: 'GET',
            data: { since_id: lastKnownMsgId },
            dataType: 'json',
            timeout: 5000,
            success: function(res) {
                if (res && res.has_new && Array.isArray(res.new_messages) && res.new_messages.length > 0) {
                    lastKnownMsgId = res.latest_id;
                    
                    // Mainkan suara & tampilkan toast
                    playNotificationSound();
                    const latestMsg = res.new_messages[0];
                    const sender = latestMsg.direction === 'out' ? latestMsg.to_phone : latestMsg.from_phone;
                    const preview = latestMsg.message || 'Pesan baru diterima';
                    const dirLabel = latestMsg.direction === 'in' ? '📨 Pesan Masuk' : '📤 Pesan Keluar';
                    window.showLiveToast(`${dirLabel} (+${sender})`, preview);

                    // Auto-reload DataTable jika sedang di halaman Message History
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#historyTable')) {
                        $('#historyTable').DataTable().ajax.reload(null, false);
                    }

                    // Auto-reload Dashboard jika sedang di halaman Dashboard
                    if (typeof window.fetchDashboardStats === 'function') {
                        window.fetchDashboardStats();
                    }

                    // Dispatch custom event untuk listener lain di halaman mana pun
                    window.dispatchEvent(new CustomEvent('wagtw:new_message', { detail: res.new_messages }));
                } else if (res && res.latest_id) {
                    lastKnownMsgId = Math.max(lastKnownMsgId, res.latest_id);
                }
            },
            complete: function() {
                isPolling = false;
            }
        });
    }

    // Jalankan polling setiap 3.5 detik
    setInterval(pollNewMessages, 3500);

    // Keep-alive & Auto-Relogin ping ke Node Engine setiap 60 detik selama tab browser WAGTW terbuka
    function keepEngineAlive() {
        $.ajax({
            url: BASEURL + '/api/keepalive',
            type: 'GET',
            dataType: 'json',
            timeout: 10000
        });
    }
    keepEngineAlive();
    setInterval(keepEngineAlive, 60000);

    // Initial Active Check
    updateSidebarActive(window.location.href);

    // --- Mobile Sidebar Logic ---
    const sidebar = $('#mainSidebar');
    const sidebarOverlay = $('#mobileSidebarOverlay');

    function openSidebar() {
        sidebar.removeClass('-translate-x-full');
        sidebarOverlay.removeClass('hidden');
        setTimeout(() => sidebarOverlay.removeClass('opacity-0').addClass('opacity-100'), 10);
    }

    function closeSidebar() {
        sidebar.addClass('-translate-x-full');
        sidebarOverlay.removeClass('opacity-100').addClass('opacity-0');
        setTimeout(() => sidebarOverlay.addClass('hidden'), 300);
    }

    $(document).on('click', '#openSidebarBtn', openSidebar);
    $(document).on('click', '#mobileBottomMenuBtn', function() {
        if (sidebar.hasClass('-translate-x-full')) {
            openSidebar();
        } else {
            closeSidebar();
        }
    });
    $(document).on('click', '#closeSidebarBtn, #mobileSidebarOverlay, .nav-link, .mobile-nav-link', function(e) {
        if(window.innerWidth < 768) {
            closeSidebar();
        }
    });

    // --- PWA Service Worker & Install Aplikasi ---
    window.deferredPwaPrompt = window.deferredPwaPrompt || null;

    function isPwaStandalone() {
        return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
            || window.navigator.standalone === true;
    }

    function syncPwaMenuState() {
        const btn = $('#btnInstallAppMenu');
        const txt = $('#installAppMenuText');
        const badge = $('#installAppMenuBadge');
        if (!btn.length) return;

        if (isPwaStandalone()) {
            txt.text('Aplikasi Terpasang');
            badge.removeClass('bg-indigo-600 bg-emerald-600').addClass('bg-emerald-600').text('Aktif');
            btn.removeClass('text-indigo-700 bg-indigo-50/70 hover:bg-indigo-100')
               .addClass('text-emerald-700 bg-emerald-50 hover:bg-emerald-100');
        } else if (window.deferredPwaPrompt) {
            txt.text('Install Aplikasi');
            badge.removeClass('bg-emerald-600').addClass('bg-indigo-600').text('Siap');
        } else {
            txt.text('Install Aplikasi');
            badge.removeClass('bg-emerald-600').addClass('bg-indigo-600').text('App');
        }
    }

    window.syncPwaMenuState = syncPwaMenuState;

    if ('serviceWorker' in navigator && typeof BASEURL !== 'undefined') {
        navigator.serviceWorker.register(BASEURL + '/sw.js', { scope: BASEURL + '/' }).catch(function() {});
    }

    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        window.deferredPwaPrompt = e;
        syncPwaMenuState();
    });

    window.addEventListener('appinstalled', function() {
        window.deferredPwaPrompt = null;
        syncPwaMenuState();
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'WAGTW berhasil dipasang sebagai aplikasi!',
                showConfirmButton: false,
                timer: 3000
            });
        }
    });

    window.triggerPwaInstall = async function() {
        if (window.innerWidth < 768) {
            closeSidebar();
        }

        if (isPwaStandalone()) {
            Swal.fire({
                icon: 'success',
                title: 'Aplikasi Sudah Terpasang',
                text: 'WAGTW saat ini sudah berjalan dalam mode aplikasi terpasang (PWA).',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Uninstall Aplikasi',
                cancelButtonText: 'Tutup'
            }).then(function(res) {
                if (res.isConfirmed && typeof window.triggerPwaUninstall === 'function') {
                    window.triggerPwaUninstall();
                }
            });
            return;
        }

        if (!window.deferredPwaPrompt && 'serviceWorker' in navigator && typeof BASEURL !== 'undefined') {
            try {
                await navigator.serviceWorker.register(BASEURL + '/sw.js', { scope: BASEURL + '/' });
                await new Promise(r => setTimeout(r, 400));
            } catch (_) {}
        }

        if (window.deferredPwaPrompt) {
            try {
                window.deferredPwaPrompt.prompt();
                const choice = await window.deferredPwaPrompt.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    window.deferredPwaPrompt = null;
                    syncPwaMenuState();
                }
            } catch (_) {}
            return;
        }

        const ua = navigator.userAgent || '';
        const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        const isAndroid = /Android/i.test(ua);

        let guideHtml = '';
        if (isIos) {
            guideHtml = `<div class="text-left text-xs text-gray-600 space-y-2 leading-relaxed">
                <p>Untuk memasang <strong>WAGTW</strong> di iPhone/iPad (Safari):</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Tap ikon <strong>Bagikan / Share</strong> (kotak dengan panah ke atas) di bagian bawah Safari.</li>
                    <li>Gulir ke bawah lalu pilih <strong>Tambahkan ke Layar Utama (Add to Home Screen)</strong>.</li>
                    <li>Tap <strong>Tambah / Add</strong> di pojok kanan atas.</li>
                </ol>
            </div>`;
        } else if (isAndroid) {
            guideHtml = `<div class="text-left text-xs text-gray-600 space-y-2 leading-relaxed">
                <p>Popup install otomatis ditahan oleh browser HP (biasanya karena aplikasi baru saja di-uninstall atau setting Brave Shields).</p>
                <p><strong>Cara langsung memasang di Brave / Chrome Android:</strong></p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Tap ikon titik tiga (<strong>⋮</strong>) di pojok kanan bawah atau kanan atas browser.</li>
                    <li>Pilih <strong>Tambahkan ke layar utama</strong> / <strong>Install app</strong>.</li>
                    <li>Pilih <strong>Instal</strong> (bukan sekadar shortcut) agar tampil sebagai aplikasi layar penuh.</li>
                </ol>
            </div>`;
        } else {
            guideHtml = `<div class="text-left text-xs text-gray-600 space-y-2 leading-relaxed">
                <p>Untuk memasang <strong>WAGTW</strong> di komputer (Chrome / Edge / Brave):</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Klik ikon <strong>Install (⊕ / layar dengan panah)</strong> di sisi kanan address bar browser.</li>
                    <li>Atau buka menu browser (<strong>⋮</strong>) → <strong>Cast, save, and share</strong> → <strong>Install page as app</strong>.</li>
                </ol>
            </div>`;
        }

        Swal.fire({
            icon: 'info',
            title: 'Cara Install Aplikasi WAGTW',
            html: guideHtml,
            confirmButtonColor: '#4f46e5',
            confirmButtonText: 'Mengerti'
        });
    };

    window.triggerPwaUninstall = async function() {
        if (window.innerWidth < 768) {
            closeSidebar();
        }

        const ua = navigator.userAgent || '';
        const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;
        const isAndroid = /Android/i.test(ua);

        let hintSteps = '';
        if (isAndroid) {
            hintSteps = `<ol class="list-decimal pl-4 space-y-1 mt-1.5">
                <li>Tekan &amp; tahan ikon <strong>WAGTW</strong> di layar utama HP → pilih <strong>Uninstall / Hapus</strong>.</li>
                <li>Atau buka <strong>Setelan HP → Aplikasi → WAGTW → Uninstall</strong>.</li>
            </ol>`;
        } else if (isIos) {
            hintSteps = `<ol class="list-decimal pl-4 space-y-1 mt-1.5">
                <li>Tekan &amp; tahan ikon <strong>WAGTW</strong> di Home Screen → pilih <strong>Hapus App / Remove App</strong>.</li>
            </ol>`;
        } else {
            hintSteps = `<ol class="list-decimal pl-4 space-y-1 mt-1.5">
                <li>Klik tombol menu (<strong>⋮</strong>) di pojok kanan atas jendela aplikasi WAGTW.</li>
                <li>Pilih <strong>Uninstall WAGTW</strong> → klik <strong>Remove</strong>.</li>
            </ol>`;
        }

        const confirmRes = await Swal.fire({
            icon: 'warning',
            title: 'Uninstall Aplikasi WAGTW?',
            html: `<div class="text-left text-xs text-gray-600 space-y-2 leading-relaxed">
                <p>Tombol ini akan membersihkan data cache &amp; Service Worker PWA di browser.</p>
                <p class="font-semibold text-gray-800">Catatan: Ikon aplikasi di layar perangkat harus dihapus manual melalui sistem:</p>
                ${hintSteps}
            </div>`,
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Bersihkan Cache & Reset PWA',
            cancelButtonText: 'Batal'
        });
        if (!confirmRes.isConfirmed) return;

        let swRemoved = 0;
        let cacheRemoved = 0;
        try {
            if ('serviceWorker' in navigator) {
                const regs = await navigator.serviceWorker.getRegistrations();
                for (const reg of regs) {
                    if (await reg.unregister()) swRemoved++;
                }
            }
            if ('caches' in window) {
                const keys = await caches.keys();
                for (const k of keys) {
                    if (await caches.delete(k)) cacheRemoved++;
                }
            }
        } catch (_) {}

        window.deferredPwaPrompt = null;
        syncPwaMenuState();

        const afterRes = await Swal.fire({
            icon: 'success',
            title: 'Cache PWA Dibersihkan',
            html: `<div class="text-left text-xs text-gray-600 space-y-2 leading-relaxed">
                <p>Service Worker (<strong>${swRemoved}</strong>) &amp; Cache offline (<strong>${cacheRemoved}</strong>) telah dibersihkan.</p>
                <p>Setelah menghapus ikon aplikasi di layar utama, klik <strong>Muat Ulang Halaman</strong> jika ingin meng-install ulang aplikasi dengan tampilan terbaru.</p>
            </div>`,
            showCancelButton: true,
            confirmButtonColor: '#059669',
            confirmButtonText: 'Muat Ulang Halaman',
            cancelButtonText: 'Tutup'
        });
        if (afterRes.isConfirmed) {
            window.location.reload();
        }
    };

    $(document).on('click', '#btnInstallAppMenu', function(e) {
        e.preventDefault();
        if (typeof window.triggerPwaInstall === 'function') window.triggerPwaInstall();
    });

    $(document).on('click', '#btnUninstallAppMenu', function(e) {
        e.preventDefault();
        if (typeof window.triggerPwaUninstall === 'function') window.triggerPwaUninstall();
    });

    window.addEventListener('wagtw:page_loaded', syncPwaMenuState);
    syncPwaMenuState();
    setTimeout(syncPwaMenuState, 500);

});
