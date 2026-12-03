//modul pembeljaran
(function initModulePage() {

    const moduleGrid = document.getElementById('moduleGrid');

    if (!moduleGrid) {
        return;
    }

    const CARDS_PER_PAGE = 6;

    let currentModulePage = 1;
    let activeModuleClass = 'all';

    const moduleSearch = document.getElementById('moduleSearch');
    const moduleSort = document.getElementById('sort');
    const moduleFilterButtons = document.querySelectorAll('.filter-btn[data-kelas]');
    const modulePagination = document.getElementById('modulePagination');
    const moduleEmptyState = document.getElementById('moduleEmptyState');
    const moduleResultCount = document.getElementById('moduleResultCount');


    function allModuleCards() {
        return Array.from(
            moduleGrid.querySelectorAll('.module-card')
        );
    }

    function filteredModuleCards() {
        const keyword = ((moduleSearch && moduleSearch.value) || '')
            .trim()
            .toLowerCase();
        let cards = allModuleCards().filter(card => {
            const searchable = (card.dataset.search || '').toLowerCase();
            const cardClass = card.dataset.kelas || '';
            const matchesSearch =
                keyword === ''
                || searchable.includes(keyword);

            const matchesClass =
                activeModuleClass === 'all'
                || cardClass === activeModuleClass;

            return matchesSearch && matchesClass;
        });

        const sortValue = (moduleSort && moduleSort.value) || 'newest';
        cards.sort((a, b) => {

            if (sortValue === 'oldest') {
                return (
                    Number(a.dataset.created)
                    - Number(b.dataset.created)
                );
            }

            if (sortValue === 'az') {
                return (a.dataset.title || '').localeCompare(
                    b.dataset.title || '',
                    'id'
                );
            }


            if (sortValue === 'za') {
                return (b.dataset.title || '').localeCompare(
                    a.dataset.title || '',
                    'id'
                );
            }

            return (
                Number(b.dataset.created)
                - Number(a.dataset.created)
            );
        });


        return cards;
    }


    function renderModules() {
        const allCards = allModuleCards();
        const cards = filteredModuleCards();
        allCards.forEach(card => {
            card.style.display = 'none';
        });
        const totalItems = cards.length;
        const totalPages = Math.max(
            1,
            Math.ceil(totalItems / CARDS_PER_PAGE)
        );
        if (currentModulePage > totalPages) {
            currentModulePage = totalPages;
        }

        const start = (currentModulePage - 1) * CARDS_PER_PAGE;
        const end = start + CARDS_PER_PAGE;

        cards
            .slice(start, end)
            .forEach(card => {

                card.style.display = '';

                /*
                Pindahkan urutan DOM sesuai
                hasil sorting, tanpa mengubah
                bentuk card.
                */
                moduleGrid.appendChild(card);
            });


        if (moduleResultCount) {
            moduleResultCount.textContent =
                totalItems + ' modul tersedia';
        }


        if (moduleEmptyState) {
            moduleEmptyState.style.display =
                totalItems === 0
                    ? 'flex'
                    : 'none';
        }

        renderModulePagination(
            totalPages,
            totalItems
        );
    }

    function buildModulePageList(totalPages) {

        /*
        Dibuat sama dengan halaman video:
        jika <= 6 halaman tampil semua.
        */
        if (totalPages <= 6) {

            return Array.from(
                { length: totalPages },
                (_, index) => index + 1
            );
        }


        let pages = [
            1,
            2,
            3,
            '...',
            totalPages
        ];


        if (
            currentModulePage > 3
            &&
            currentModulePage < totalPages
        ) {

            pages = [
                1,
                '...',
                currentModulePage,
                '...',
                totalPages
            ];
        }

        return pages;
    }


    function renderModulePagination(
        totalPages,
        totalItems
    ) {

        if (!modulePagination) {
            return;
        }

        modulePagination.innerHTML = '';


        if (totalItems === 0) {
            return;
        }


        /*
        Tombol Previous
        */
        const prev = document.createElement('button');

        prev.className =
            'page-btn'
            + (
                currentModulePage === 1
                    ? ' disabled'
                    : ''
            );


        prev.innerHTML =
            '<i class="fa-solid fa-chevron-left"></i>';

        prev.disabled = currentModulePage === 1;


        prev.addEventListener('click', () => {
            if (currentModulePage > 1) {
                currentModulePage--;
                renderModules();
                scrollToModuleGrid();
            }
        });

        modulePagination.appendChild(prev);
        /*
        Nomor halaman
        */
        const pages = buildModulePageList(totalPages);


        pages.forEach(page => {

            if (page === '...') {
                const dots = document.createElement('span');
                dots.textContent = '...';
                modulePagination.appendChild(dots);
                return;
            }


            const button = document.createElement('button');


            button.className =
                'page-btn'
                + (
                    page === currentModulePage
                        ? ' active'
                        : ''
                );


            button.textContent = page;
            button.addEventListener('click', () => {

                currentModulePage = page;

                renderModules();

                scrollToModuleGrid();
            });


            modulePagination.appendChild(button);
        });


        /*
        Tombol Next
        */
        const next = document.createElement('button');


        next.className =
            'page-btn'
            + (
                currentModulePage === totalPages
                    ? ' disabled'
                    : ''
            );


        next.innerHTML =
            '<i class="fa-solid fa-chevron-right"></i>';


        next.disabled =
            currentModulePage === totalPages;


        next.addEventListener('click', () => {

            if (currentModulePage < totalPages) {

                currentModulePage++;

                renderModules();

                scrollToModuleGrid();
            }
        });


        modulePagination.appendChild(next);
    }


    function scrollToModuleGrid() {

        var resultInfo = document.querySelector('.result-info');

        if (resultInfo && resultInfo.scrollIntoView) {
            resultInfo.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }


    /*
    SEARCH
    */
    if (moduleSearch) {
        moduleSearch.addEventListener('input', function () {

            currentModulePage = 1;

            renderModules();
        });
    }


    /*
    SORT
    */
    if (moduleSort) {
        moduleSort.addEventListener('change', function () {

            currentModulePage = 1;

            renderModules();
        });
    }


    /*
    FILTER KELAS
    */
    moduleFilterButtons.forEach(button => {

        button.addEventListener('click', () => {

            moduleFilterButtons.forEach(btn => {
                btn.classList.remove('active');
            });


            button.classList.add('active');


            activeModuleClass =
                button.dataset.kelas || 'all';


            currentModulePage = 1;


            renderModules();
        });
    });
    renderModules();
})();

(function () {
    'use strict';

    /*
       PENGAMAN ANTI-DUPLIKASI.
       Cukup satu kali init per halaman. Jika kode ini terpasang
       dua kali (file dimuat dua kali atau kode ditempel dua kali),
       listener tombol hamburger akan dobel - dan dua toggle pada
       tombol yang sama saling membatalkan: yang satu membuka,
       yang satunya langsung menutup lagi sehingga hamburger
       terasa "tidak bisa dibuka".
    */
   if (window.__modulMobileInit === true) {
        return;
    }

    window.__modulMobileInit = true;


    var MOBILE_BREAKPOINT = 800;

    function isMobile() {
        return window.innerWidth <= MOBILE_BREAKPOINT;
    }

    function qs(selector, root) {
        return (root || document).querySelector(selector);
    }

    function qsa(selector, root) {
        return Array.prototype.slice.call(
            (root || document).querySelectorAll(selector)
        );
    }


    /* ======================================================
       1. SIDEBAR OFF-CANVAS (TOMBOL HAMBURGER)
       ====================================================== */

    function initSidebar() {

        var menuToggle = document.getElementById('menuToggle');
        var sidebar    = document.getElementById('sidebar');
        var overlay    = document.getElementById('sidebarOverlay');
        var closeBtn   = document.getElementById('sidebarClose');

        if (!sidebar) {
            return;
        }


        function unlockScroll() {
            document.body.classList.remove('sidebar-open');
            document.body.style.overflow = '';
            document.body.style.touchAction = '';
        }


        function openSidebar() {
            sidebar.classList.add('active');

            if (overlay) {
                overlay.classList.add('active');
                overlay.setAttribute('aria-hidden', 'false');
            }

            document.body.classList.add('sidebar-open');
            document.body.style.overflow = 'hidden';

            if (menuToggle) {
                menuToggle.setAttribute('aria-expanded', 'true');
            }
        }


        function closeSidebar() {
            sidebar.classList.remove('active');

            if (overlay) {
                overlay.classList.remove('active');
                overlay.setAttribute('aria-hidden', 'true');
            }

            unlockScroll();

            if (menuToggle) {
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        }


        function toggleSidebar() {
            if (sidebar.classList.contains('active')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        }


        /* Tombol hamburger */
        if (menuToggle) {
            menuToggle.addEventListener('click', function (event) {
                event.preventDefault();
                toggleSidebar();
            });
        }

        /* Tombol X di header sidebar */
        if (closeBtn) {
            closeBtn.addEventListener('click', function (event) {
                event.preventDefault();
                closeSidebar();
            });
        }

        /* Klik area gelap (overlay) */
        if (overlay) {
            overlay.addEventListener('click', closeSidebar);
        }

        /* Tombol Escape */
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' || event.keyCode === 27) {
                closeSidebar();
            }
        });

        /* Klik menu → tutup sidebar (navigasi halaman) */
        qsa('.menu-item', sidebar).forEach(function (item) {
            item.addEventListener('click', function () {
                if (isMobile()) {
                    closeSidebar();
                }
            });
        });

        /* Jendela dilebarkan ke desktop → reset keadaan */
        window.addEventListener('resize', function () {
            if (!isMobile()) {
                closeSidebar();
            }
        });

    
        window.addEventListener('pageshow', unlockScroll);

        closeSidebar();
        unlockScroll();
    }

    function setupFilterStrip(strip) {

        if (!strip || strip.dataset.scrollReady === '1') {
            return;
        }

        strip.dataset.scrollReady = '1';


        /* --- Roda mouse → geser horizontal --- */
        strip.addEventListener('wheel', function (event) {

            if (Math.abs(event.deltaY) <= Math.abs(event.deltaX)) {
                return;
            }

            var maxScroll = strip.scrollWidth - strip.clientWidth;

            if (maxScroll <= 0) {
                return;
            }

            var before = strip.scrollLeft;

            strip.scrollLeft = before + event.deltaY;

            if (strip.scrollLeft !== before) {
                event.preventDefault();
            }

        }, { passive: false });


        /* --- Drag dengan mouse / pointer --- */
        var dragging = false;
        var moved    = false;
        var startX   = 0;
        var startLeft = 0;

        strip.addEventListener('mousedown', function (event) {

            if (event.button !== 0) {
                return;
            }

            dragging  = true;
            moved     = false;
            startX    = event.pageX;
            startLeft = strip.scrollLeft;
        });

        window.addEventListener('mousemove', function (event) {

            if (!dragging) {
                return;
            }

            var distance = event.pageX - startX;

            if (Math.abs(distance) > 4) {
                moved = true;
                strip.scrollLeft = startLeft - distance;
            }
        });

        window.addEventListener('mouseup', function () {
            dragging = false;
        });

        /*
           Hasil drag jangan ikut memicu klik chip filter.
        */
        strip.addEventListener('click', function (event) {

            if (moved) {
                event.preventDefault();
                event.stopPropagation();
                moved = false;
            }

        }, true);


        /* --- Tampilkan / sembunyikan scrollbar tipis --- */
        function updateScrollState() {

            var scrollable =
                (strip.scrollWidth - strip.clientWidth) > 2;

            if (scrollable) {
                strip.classList.add('is-scrollable');
            } else {
                strip.classList.remove('is-scrollable');
            }
        }

        strip.addEventListener('scroll', updateScrollState, { passive: true });
        window.addEventListener('resize', updateScrollState);

        updateScrollState();
    }


    function initFilterScroll() {
        qsa('.filter-left').forEach(setupFilterStrip);
    }


    function scrollToResults() {

        if (!isMobile()) {
            return;
        }

        var target = qs('.result-info');

        if (target && typeof target.scrollIntoView === 'function') {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }


    function initAutoScrollToResults() {

        qsa('.filter-btn[data-kelas]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.setTimeout(scrollToResults, 80);
            });
        });

        var sortSelect = document.getElementById('sort');

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                window.setTimeout(scrollToResults, 80);
            });
        }
    }


    function syncMobileViewportHeight() {

        var height = window.innerHeight;

        if (window.visualViewport && window.visualViewport.height) {
            height = window.visualViewport.height;
        }

        document.documentElement.style.setProperty(
            '--mobile-viewport-height',
            Math.round(height) + 'px'
        );
    }


    function initViewportSync() {

        syncMobileViewportHeight();

        window.addEventListener('resize', syncMobileViewportHeight);
        window.addEventListener('orientationchange', syncMobileViewportHeight);

        if (window.visualViewport) {
            window.visualViewport.addEventListener(
                'resize',
                syncMobileViewportHeight
            );
        }
    }


    /* ======================================================
       JALANKAN
       ====================================================== */

    function initMobileView() {
        initSidebar();
        initFilterScroll();
        initAutoScrollToResults();
        initViewportSync();
    }


    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileView);
    } else {
        initMobileView();
    }

})();


/* ======================================================
   LONCENG NOTIFIKASI - buka/tutup panel + badge "belum dibaca"
   Berjalan sekali per halaman (flag window.__notifBellInit).
   ====================================================== */
(function () {
    if (window.__notifBellInit) {
        return;
    }

    window.__notifBellInit = true;

    var bellButton = document.getElementById('notificationButton');
    var bellPanel = document.getElementById('notificationPanel');

    if (!bellButton || !bellPanel) {
        return;
    }

    var bellBadge = bellButton.querySelector('.notification');
    var bellItems = Array.prototype.slice.call(
        bellPanel.querySelectorAll('.notification-item[data-time]')
    );
    var lastRead = 0;

    try {
        lastRead = parseInt(window.localStorage.getItem('dspi_notif_read') || '0', 10) || 0;
    } catch (error) {
        lastRead = 0;
    }

    function refreshBadge() {
        if (!bellItems.length) {
            return;
        }

        var unread = 0;

        bellItems.forEach(function (item) {
            var time = parseInt(item.getAttribute('data-time'), 10) || 0;

            if (time > lastRead) {
                unread++;
            }
        });

        if (unread > 0) {
            if (!bellBadge) {
                bellBadge = document.createElement('span');
                bellBadge.className = 'notification';
                bellButton.appendChild(bellBadge);
            }

            bellBadge.textContent = unread > 99 ? '99+' : String(unread);
            bellBadge.style.display = '';
        } else if (bellBadge) {
            bellBadge.style.display = 'none';
        }
    }

    function markRead() {
        var newest = 0;

        bellItems.forEach(function (item) {
            var time = parseInt(item.getAttribute('data-time'), 10) || 0;

            if (time > newest) {
                newest = time;
            }
        });

        if (newest > lastRead) {
            lastRead = newest;

            try {
                window.localStorage.setItem('dspi_notif_read', String(lastRead));
            } catch (error) {
                /* localStorage bisa gagal di mode privat */
            }
        }
    }

    refreshBadge();

    bellButton.addEventListener('click', function (event) {
        event.stopPropagation();
        bellPanel.classList.toggle('show');

        if (bellPanel.classList.contains('show')) {
            markRead();
            refreshBadge();
        }
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.notification-wrapper')) {
            bellPanel.classList.remove('show');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            bellPanel.classList.remove('show');
        }
    });
})();


/* ======================================================
   MODAL BANTUAN (idempoten)
   Buka via #helpButton, tutup via tombol X, klik luar
   kartu, atau tombol Escape.
   ====================================================== */
(function () {
    if (window.__helpModalInit) {
        return;
    }

    window.__helpModalInit = true;

    var helpButton = document.getElementById('helpButton');
    var helpModal = document.getElementById('helpModal');
    var helpClose = document.getElementById('helpClose');

    if (!helpButton || !helpModal) {
        return;
    }

    helpButton.addEventListener('click', function (event) {
        event.preventDefault();
        helpModal.classList.add('show');
    });

    if (helpClose) {
        helpClose.addEventListener('click', function () {
            helpModal.classList.remove('show');
        });
    }

    helpModal.addEventListener('click', function (event) {
        if (event.target === helpModal) {
            helpModal.classList.remove('show');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            helpModal.classList.remove('show');
        }
    });
})();