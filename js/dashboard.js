// ======================================================
// DASHBOARD
// ======================================================

(function () {
    // Mobile browser viewport fix (iOS Safari / Android Chrome)
    function syncMobileViewportHeight() {
        const viewportHeight = window.visualViewport
            ? window.visualViewport.height
            : window.innerHeight;

        document.documentElement.style.setProperty(
            '--mobile-viewport-height',
            `${Math.round(viewportHeight)}px`
        );
    }

    syncMobileViewportHeight();
    window.addEventListener('resize', syncMobileViewportHeight, { passive: true });
    window.addEventListener('orientationchange', syncMobileViewportHeight, { passive: true });

    if (window.visualViewport) {
        window.visualViewport.addEventListener(
            'resize',
            syncMobileViewportHeight,
            { passive: true }
        );
    }

    const searchInput = document.getElementById('dashboardSearchInput');
    const searchResults = document.getElementById('dashboardSearchResults');
    const searchItems = Array.from(
        document.querySelectorAll('.search-result-item')
    );

    const searchNoResult = document.getElementById('searchNoResult');
    const searchClear = document.getElementById('searchClear');
    const focusSearchButton = document.getElementById('focusSearchButton');

    const notificationButton = document.getElementById('notificationButton');
    const notificationPanel = document.getElementById('notificationPanel');

    /* --- Lonceng: badge "belum dibaca" berbasis localStorage --- */
    let notificationBadge = notificationButton
        ? notificationButton.querySelector('.notification')
        : null;

    const notificationItems = notificationPanel
        ? Array.from(
              notificationPanel.querySelectorAll(
                  '.notification-item[data-time]'
              )
          )
        : [];

    let notificationLastRead = 0;

    try {
        notificationLastRead =
            parseInt(
                localStorage.getItem('dspi_notif_read') || '0',
                10
            ) || 0;
    } catch (error) {
        notificationLastRead = 0;
    }

    function refreshNotificationBadge() {
        if (!notificationButton || !notificationItems.length) {
            return;
        }

        let unread = 0;

        notificationItems.forEach(item => {
            const time = parseInt(item.dataset.time, 10) || 0;

            if (time > notificationLastRead) {
                unread++;
            }
        });

        if (unread > 0) {
            if (!notificationBadge) {
                notificationBadge =
                    document.createElement('span');
                notificationBadge.className = 'notification';
                notificationButton.appendChild(
                    notificationBadge
                );
            }

            notificationBadge.textContent =
                unread > 99 ? '99+' : String(unread);
            notificationBadge.style.display = '';
        } else if (notificationBadge) {
            notificationBadge.style.display = 'none';
        }
    }

    function markNotificationRead() {
        if (!notificationItems.length) {
            return;
        }

        let newest = 0;

        notificationItems.forEach(item => {
            const time = parseInt(item.dataset.time, 10) || 0;

            if (time > newest) {
                newest = time;
            }
        });

        if (newest > notificationLastRead) {
            notificationLastRead = newest;

            try {
                localStorage.setItem(
                    'dspi_notif_read',
                    String(notificationLastRead)
                );
            } catch (error) {
                /* localStorage bisa gagal di mode privat */
            }
        }
    }

    refreshNotificationBadge();

    const helpButton = document.getElementById('helpButton');
    const helpModal = document.getElementById('helpModal');
    const helpClose = document.getElementById('helpClose');

    const showAllPopular = document.getElementById('showAllPopular');
    const popularExtra = Array.from(
        document.querySelectorAll('.popular-extra')
    );

    function normalizeText(value) {
        return (value || '').trim().toLowerCase();
    }


    function runSearch() {

        if (
            !searchInput ||
            !searchResults ||
            !searchNoResult ||
            !searchClear
        ) {
            return;
        }

        const keyword = normalizeText(searchInput.value);

        let visible = 0;


        searchItems.forEach(item => {

            const matches =
                keyword !== '' &&
                normalizeText(item.dataset.search).includes(keyword);

            const shouldShow =
                matches && visible < 6;


            item.style.display =
                shouldShow ? 'flex' : 'none';


            if (shouldShow) {
                visible++;
            }

        });


        searchNoResult.style.display =
            keyword !== '' && visible === 0
                ? 'flex'
                : 'none';


        searchResults.classList.toggle(
            'show',
            keyword !== ''
        );


        searchClear.classList.toggle(
            'show',
            keyword !== ''
        );
    }


    function closeSearch() {

        if (!searchResults) {
            return;
        }

        searchResults.classList.remove('show');
    }

    if (searchInput) {

        searchInput.addEventListener(
            'input',
            runSearch
        );


        searchInput.addEventListener(
            'focus',
            () => {

                if (
                    searchInput.value.trim() !== ''
                ) {
                    runSearch();
                }

            }
        );

    }


    if (searchClear && searchInput) {

        searchClear.addEventListener(
            'click',
            () => {

                searchInput.value = '';

                searchInput.focus();

                runSearch();

            }
        );

    }


    if (focusSearchButton && searchInput) {

        focusSearchButton.addEventListener(
            'click',
            () => {

                const dashboardSearch =
                    document.getElementById(
                        'dashboardSearch'
                    );


                if (dashboardSearch) {

                    dashboardSearch.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                }


                setTimeout(
                    () => searchInput.focus(),
                    250
                );

            }
        );

    }

    if (searchInput) {

        document
            .querySelectorAll('.quick-search')
            .forEach(button => {

                button.addEventListener(
                    'click',
                    () => {

                        searchInput.value =
                            button.dataset.keyword || '';

                        runSearch();


                        setTimeout(
                            () => searchInput.focus(),
                            150
                        );

                    }
                );

            });

    }

    if (
        notificationButton &&
        notificationPanel
    ) {

        notificationButton.addEventListener(
            'click',
            event => {

                event.stopPropagation();

                notificationPanel.classList.toggle(
                    'show'
                );

                if (
                    notificationPanel.classList.contains(
                        'show'
                    )
                ) {
                    markNotificationRead();
                    refreshNotificationBadge();
                }

            }
        );

    }

    if (
        helpButton &&
        helpModal
    ) {

        helpButton.addEventListener(
            'click',
            event => {

                event.preventDefault();

                helpModal.classList.add('show');

            }
        );

    }


    if (
        helpClose &&
        helpModal
    ) {

        helpClose.addEventListener(
            'click',
            () => {

                helpModal.classList.remove('show');

            }
        );

    }

    // =========================
    // MOBILE SIDEBAR
    // =========================

    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarMenuItems = document.querySelectorAll('.sidebar .menu-item');

    function openSidebar() {
        if (!sidebar || !sidebarOverlay) return;

        sidebar.classList.add('active');
        sidebarOverlay.classList.add('active');
        document.body.classList.add('sidebar-open');
        if (menuToggle) { menuToggle.setAttribute('aria-expanded', 'true'); }
    }

    function closeSidebar() {
        if (!sidebar || !sidebarOverlay) return;

        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
        document.body.classList.remove('sidebar-open');
        if (menuToggle) { menuToggle.setAttribute('aria-expanded', 'false'); }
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

    sidebarMenuItems.forEach(function (item) {
        item.addEventListener('click', function () {
            if (window.innerWidth <= 800) {
                closeSidebar();
            }
        });
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 800) {
            closeSidebar();
        }
    });

    if (helpModal) {
        helpModal.addEventListener(
            'click',
            event => {
                if (event.target === helpModal) {
                    helpModal.classList.remove('show');
                }
            }
        );
    }

    if (showAllPopular) {

        let expanded = false;


        showAllPopular.addEventListener(
            'click',
            () => {

                expanded = !expanded;


                popularExtra.forEach(item => {

                    item.classList.toggle(
                        'show',
                        expanded
                    );

                });


                showAllPopular.innerHTML =
                    expanded

                        ? 'Tampilkan sedikit <i class="fa-solid fa-arrow-up"></i>'

                        : 'Lihat semua <i class="fa-solid fa-arrow-right"></i>';

            }
        );

    }

    document.addEventListener(
        'click',
        event => {

            if (
                !event.target.closest(
                    '#dashboardSearch'
                )
            ) {

                closeSearch();

            }


            if (
                notificationPanel &&
                !event.target.closest(
                    '.notification-wrapper'
                )
            ) {

                notificationPanel.classList.remove(
                    'show'
                );

            }

        }
    );

  document.addEventListener(
        'keydown',
        event => {
            if (event.key === 'Escape') {
                closeSearch();

                if (helpModal) {
                    helpModal.classList.remove('show');
                }

                if (notificationPanel) {
                    notificationPanel.classList.remove('show');
                }

                closeSidebar();
            }
        }
    );
})();


document.addEventListener(
    'DOMContentLoaded',
    function () {

        const slider =
            document.querySelector(
                '.profile-illustration'
            );


        // Jika bukan halaman Tentang Kami,
        // slider tidak dijalankan.
        if (!slider) {
            return;
        }


        const slides =
            Array.from(
                slider.querySelectorAll(
                    '.profile-slide'
                )
            );


        const dots =
            Array.from(
                slider.querySelectorAll(
                    '.profile-dot'
                )
            );


        // Harus ada minimal 2 gambar.
        if (slides.length <= 1) {
            return;
        }


        let currentIndex = 0;

        let timer = null;


        // Waktu pergantian gambar.
        // 4500 = 4,5 detik.
        const interval = 2000;

        function showSlide(index) {

            currentIndex =
                (index + slides.length)
                % slides.length;


            slides.forEach(
                (slide, i) => {

                    slide.classList.toggle(
                        'active',
                        i === currentIndex
                    );

                }
            );


            dots.forEach(
                (dot, i) => {

                    dot.classList.toggle(
                        'active',
                        i === currentIndex
                    );

                }
            );

        }

        function nextSlide() {

            showSlide(
                currentIndex + 1
            );

        }


        function startSlider() {

            stopSlider();


            timer =
                window.setInterval(
                    nextSlide,
                    interval
                );

        }

        function stopSlider() {

            if (timer !== null) {

                window.clearInterval(timer);

                timer = null;

            }

        }

        slider.addEventListener(
            'mouseenter',
            stopSlider
        );


        slider.addEventListener(
            'mouseleave',
            startSlider
        );

        showSlide(0);

        startSlider();

    }
);


/* ==========================================================
   KELAS - KONTROLER "SEMUA MATERI"
   Pencarian, filter jenis, pengurutan, pagination, chip topik,
   kartu cepat, dan tombol urut. Berjalan sekali (flag init).
   ========================================================== */
(function () {
    if (window.__kelasMaterialsInit) {
        return;
    }

    var materialGrid = document.getElementById('classMaterialGrid');

    if (!materialGrid) {
        return;
    }

    window.__kelasMaterialsInit = true;

    var cards = Array.prototype.slice.call(
        materialGrid.querySelectorAll('.learning-card')
    );

    var searchInput = document.getElementById('classSearch');
    var clearSearch = document.getElementById('clearSearch');
    var sortSelect = document.getElementById('classSort');
    var resultCount = document.getElementById('classResultCount');
    var filterText = document.getElementById('activeFilterText');
    var resetButton = document.getElementById('resetFilters');
    var emptyState = document.getElementById('classEmptyState');
    var emptyReset = document.getElementById('emptyResetButton');
    var pagination = document.getElementById('classPagination');

    var filterButtons = Array.prototype.slice.call(
        document.querySelectorAll('.material-filters .filter-btn')
    );

    var PER_PAGE = 9;
    var initialFilterText = filterText
        ? filterText.textContent.trim()
        : '';
    var classNameLabel = initialFilterText
        .replace('Menampilkan semua materi', '')
        .trim();

    var state = {
        query: '',
        filter: 'all',
        sort: 'newest',
        page: 1
    };
    var totalPages = 1;

    function normalize(value) {
        return (value || '').toLowerCase().trim();
    }

    function filterLabel() {
        if (state.filter === 'modul') {
            return 'Modul';
        }

        if (state.filter === 'video') {
            return 'Video';
        }

        return 'Semua';
    }

    function cardMatches(card) {
        if (
            state.filter !== 'all' &&
            card.getAttribute('data-type') !== state.filter
        ) {
            return false;
        }

        if (state.query !== '') {
            var haystack = card.getAttribute('data-search') || '';

            if (haystack.indexOf(state.query) === -1) {
                return false;
            }
        }

        return true;
    }

    function sortCards(list) {
        return list.slice().sort(function (a, b) {
            var createdA = parseInt(a.getAttribute('data-created'), 10) || 0;
            var createdB = parseInt(b.getAttribute('data-created'), 10) || 0;

            if (state.sort === 'popular') {
                var accessA = parseInt(a.getAttribute('data-access'), 10) || 0;
                var accessB = parseInt(b.getAttribute('data-access'), 10) || 0;

                if (accessA === accessB) {
                    return createdB - createdA;
                }

                return accessB - accessA;
            }

            if (state.sort === 'oldest') {
                return createdA - createdB;
            }

            if (state.sort === 'az') {
                return (a.getAttribute('data-title') || '').localeCompare(
                    b.getAttribute('data-title') || ''
                );
            }

            if (state.sort === 'za') {
                return (b.getAttribute('data-title') || '').localeCompare(
                    a.getAttribute('data-title') || ''
                );
            }

            return createdB - createdA;
        });
    }

    function renderPagination() {
        if (!pagination) {
            return;
        }

        pagination.innerHTML = '';

        if (totalPages <= 1) {
            pagination.style.display = 'none';
            return;
        }

        pagination.style.display = '';

        function addPageButton(content, page, options) {
            options = options || {};

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-btn';

            if (options.active) {
                button.className += ' active';
            }

            if (options.disabled) {
                button.className += ' disabled';
                button.disabled = true;
            }

            button.innerHTML = content;

            button.addEventListener('click', function () {
                if (options.disabled) {
                    return;
                }

                state.page = page;
                render();
                jumpToMaterials();
            });

            pagination.appendChild(button);
        }

        function addDots() {
            var dots = document.createElement('span');
            dots.className = 'page-dots';
            dots.textContent = '...';
            pagination.appendChild(dots);
        }

        addPageButton(
            '<i class="fa-solid fa-chevron-left"></i>',
            state.page - 1,
            { disabled: state.page <= 1 }
        );

        var visiblePages = [];

        for (var page = 1; page <= totalPages; page++) {
            if (totalPages <= 7) {
                visiblePages.push(page);
            } else if (
                page === 1 ||
                page === totalPages ||
                Math.abs(page - state.page) <= 1
            ) {
                visiblePages.push(page);
            }
        }

        var previousPage = 0;

        visiblePages.forEach(function (pageNumber) {
            if (pageNumber - previousPage > 1) {
                addDots();
            }

            addPageButton(String(pageNumber), pageNumber, {
                active: pageNumber === state.page
            });

            previousPage = pageNumber;
        });

        addPageButton(
            '<i class="fa-solid fa-chevron-right"></i>',
            state.page + 1,
            { disabled: state.page >= totalPages }
        );
    }

    function render() {
        var matched = sortCards(cards.filter(cardMatches));

        totalPages = Math.max(
            1,
            Math.ceil(matched.length / PER_PAGE)
        );

        if (state.page > totalPages) {
            state.page = totalPages;
        }

        if (state.page < 1) {
            state.page = 1;
        }

        var start = (state.page - 1) * PER_PAGE;
        var visible = matched.slice(start, start + PER_PAGE);

        matched.forEach(function (card) {
            materialGrid.appendChild(card);
        });

        cards.forEach(function (card) {
            card.style.display =
                visible.indexOf(card) !== -1 ? '' : 'none';
        });

        materialGrid.style.display = matched.length ? '' : 'none';

        if (resultCount) {
            resultCount.textContent =
                matched.length + ' materi ditemukan';
        }

        if (filterText) {
            if (state.query !== '') {
                filterText.textContent =
                    'Hasil pencarian "' +
                    (searchInput ? searchInput.value.trim() : state.query) +
                    '"' +
                    (state.filter !== 'all' ? ' · ' + filterLabel() : '');
            } else if (state.filter !== 'all') {
                filterText.textContent =
                    'Menampilkan materi ' +
                    filterLabel() +
                    (classNameLabel ? ' ' + classNameLabel : '');
            } else {
                filterText.textContent = initialFilterText;
            }
        }

        if (emptyState) {
            emptyState.style.display = matched.length ? 'none' : '';
        }

        filterButtons.forEach(function (button) {
            button.classList.toggle(
                'active',
                (button.getAttribute('data-filter') || 'all') === state.filter
            );
        });

        if (sortSelect && sortSelect.value !== state.sort) {
            sortSelect.value = state.sort;
        }

        renderPagination();
    }

    function jumpToMaterials() {
        var target = document.getElementById('semuaMateri');

        if (target && typeof target.scrollIntoView === 'function') {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    }

    function resetAll(scroll) {
        if (searchInput) {
            searchInput.value = '';
        }

        state.query = '';
        state.filter = 'all';
        state.sort = 'newest';
        state.page = 1;

        render();

        if (scroll) {
            jumpToMaterials();
        }
    }

    /* --- Pencarian --- */
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.query = normalize(searchInput.value);
            state.page = 1;
            render();
        });
    }

    if (clearSearch) {
        clearSearch.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }

            state.query = '';
            state.page = 1;
            render();
        });
    }

    /* --- Filter jenis (Semua / Modul / Video) --- */
    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            state.filter = button.getAttribute('data-filter') || 'all';
            state.page = 1;
            render();
        });
    });

    /* --- Pengurutan --- */
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            state.sort = sortSelect.value || 'newest';
            state.page = 1;
            render();
        });
    }

    /* --- Reset --- */
    if (resetButton) {
        resetButton.addEventListener('click', function () {
            resetAll(false);
        });
    }

    if (emptyReset) {
        emptyReset.addEventListener('click', function () {
            resetAll(true);
        });
    }

    /* --- Kartu cepat Modul / Video --- */
    Array.prototype.forEach.call(
        document.querySelectorAll('[data-quick-filter]'),
        function (card) {
            card.addEventListener('click', function () {
                if (searchInput) {
                    searchInput.value = '';
                }

                state.query = '';
                state.filter =
                    card.getAttribute('data-quick-filter') || 'all';
                state.page = 1;
                render();
                jumpToMaterials();
            });
        }
    );

    /* --- Chip topik (pencarian cepat) --- */
    Array.prototype.forEach.call(
        document.querySelectorAll('.topic-chip[data-topic]'),
        function (chip) {
            chip.addEventListener('click', function () {
                var topic = chip.getAttribute('data-topic') || '';

                if (searchInput) {
                    searchInput.value = topic;
                }

                state.query = normalize(topic);
                state.page = 1;
                render();
                jumpToMaterials();
            });
        }
    );

    /* --- Tombol urut di seksi Populer / Terbaru --- */
    Array.prototype.forEach.call(
        document.querySelectorAll('[data-sort-popular]'),
        function (button) {
            button.addEventListener('click', function () {
                state.sort = 'popular';
                state.page = 1;
                render();
                jumpToMaterials();
            });
        }
    );

    Array.prototype.forEach.call(
        document.querySelectorAll('[data-sort-newest]'),
        function (button) {
            button.addEventListener('click', function () {
                resetAll(true);
            });
        }
    );

    /* --- Tombol cari di topbar: lompat lalu fokus input --- */
    var topSearch = document.querySelector(
        '.top-search-btn[href="#semuaMateri"]'
    );

    if (topSearch && searchInput) {
        topSearch.addEventListener('click', function (event) {
            event.preventDefault();
            jumpToMaterials();

            window.setTimeout(function () {
                searchInput.focus({ preventScroll: true });
            }, 450);
        });
    }

    /* --- Sinkronkan tampilan awal --- */
    render();
})();