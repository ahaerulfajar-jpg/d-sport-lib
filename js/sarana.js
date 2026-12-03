document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('saranaSearch');
    const cards = Array.from(document.querySelectorAll('.equipment-card'));
    const filterButtons = Array.from(document.querySelectorAll('.filter-btn'));
    const resultCount = document.getElementById('resultCount');
    const emptyState = document.getElementById('emptyState');

    let activeFilter = 'semua';

    function applyFilter() {
        const keyword = ((searchInput && searchInput.value) || '').trim().toLowerCase();
        let visible = 0;

        cards.forEach(card => {
            const title = card.dataset.title || '';
            const category = card.dataset.category || '';
            const matchesKeyword = keyword === '' || title.includes(keyword) || category.includes(keyword);
            const matchesCategory = activeFilter === 'semua' || category.includes(activeFilter);
            const show = matchesKeyword && matchesCategory;

            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });

        if (resultCount) {
            resultCount.textContent = `${visible} materi tersedia`;
        }

        if (emptyState) {
            emptyState.hidden = visible !== 0;
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    filterButtons.forEach(button => {
        button.addEventListener('click', function () {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');
            activeFilter = (button.dataset.filter || 'semua').toLowerCase();
            applyFilter();
        });
    });

    function openModal(id) {
        const modal = document.getElementById(`modal-${id}`);
        if (!modal) return;

        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeModal(modal) {
        if (!modal) return;

        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    document.querySelectorAll('[data-modal]').forEach(button => {
        button.addEventListener('click', () => openModal(button.dataset.modal));
    });

    document.querySelectorAll('[data-close-modal]').forEach(button => {
        button.addEventListener('click', () => closeModal(button.closest('.material-modal')));
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeModal(document.querySelector('.material-modal.show'));
        }
    });
});


// ======================================================
// TAMPILAN MOBILE - SARANA & PRASARANA
//   1. Sidebar off-canvas (hamburger, overlay, tombol X)
//   2. Scroll horizontal chip filter (wheel + drag + sentuh)
//   3. Auto scroll halus ke daftar hasil saat filter diubah
// ======================================================
(function () {
    'use strict';

    /*
       Pengaman anti-duplikasi: cukup satu kali init per
       halaman, supaya listener tidak terpasang dua kali
       (dua listener tombol hamburger saling membatalkan).
    */
    if (window.__saranaMobileInit === true) {
        return;
    }

    window.__saranaMobileInit = true;

    var MOBILE_BREAKPOINT = 800;

    function isMobile() {
        return window.innerWidth <= MOBILE_BREAKPOINT;
    }


    /* ==================================================
       1. SIDEBAR OFF-CANVAS
    ================================================== */

    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    var sidebarClose = document.getElementById('sidebarClose');

    function openSidebar() {
        if (!sidebar || !sidebarOverlay) {
            return;
        }

        sidebar.classList.add('active');
        sidebarOverlay.classList.add('active');
        document.body.classList.add('sidebar-open');

        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'true');
        }
    }

    function closeSidebar() {
        if (!sidebar || !sidebarOverlay) {
            return;
        }

        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');

        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (menuToggle) {
        menuToggle.setAttribute('aria-expanded', 'false');

        menuToggle.addEventListener('click', function (event) {
            event.stopPropagation();

            if (sidebar && sidebar.classList.contains('active')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    Array.prototype.forEach.call(
        document.querySelectorAll('.sidebar .menu-item'),
        function (item) {
            item.addEventListener('click', closeSidebar);
        }
    );

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > MOBILE_BREAKPOINT) {
            closeSidebar();
        }
    });

    /* Pastikan scroll halaman terbuka lagi setelah back/forward */
    document.body.classList.remove('sidebar-open');

    window.addEventListener('pageshow', function () {
        document.body.classList.remove('sidebar-open');
    });


    /* ==================================================
       2. SCROLL HORIZONTAL CHIP FILTER (.filter-left)
       Sentuh jalan natural dari CSS (overflow-x: auto).
       Bagian ini menambahkan roda mouse -> horizontal
       dan drag pakai mouse.
    ================================================== */

    function setupFilterStrip(strip) {

        if (!strip || strip.dataset.scrollReady === '1') {
            return;
        }

        strip.dataset.scrollReady = '1';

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

        var dragging = false;
        var moved = false;
        var startX = 0;
        var startLeft = 0;

        strip.addEventListener('mousedown', function (event) {

            if (event.button !== 0) {
                return;
            }

            dragging = true;
            moved = false;
            startX = event.pageX;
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

        /* Hasil drag jangan ikut memicu klik chip filter */
        strip.addEventListener('click', function (event) {

            if (moved) {
                event.preventDefault();
                event.stopPropagation();
                moved = false;
            }

        }, true);
    }

    Array.prototype.forEach.call(
        document.querySelectorAll('.filter-left'),
        setupFilterStrip
    );


    /* ==================================================
       3. AUTO SCROLL KE DAFTAR HASIL
       Di layar kecil, saat kategori / pencarian diubah,
       halaman digulir halus ke arah bawah menuju daftar
       materi.
    ================================================== */

    function scrollToResults() {

        if (!isMobile()) {
            return;
        }

        var target = document.querySelector('.result-info');

        if (target && typeof target.scrollIntoView === 'function') {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }

    Array.prototype.forEach.call(
        document.querySelectorAll('.filter-btn'),
        function (button) {
            button.addEventListener('click', function () {
                window.setTimeout(scrollToResults, 80);
            });
        }
    );

    var saranaSearch = document.getElementById('saranaSearch');

    if (saranaSearch) {
        saranaSearch.addEventListener('change', function () {
            window.setTimeout(scrollToResults, 80);
        });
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