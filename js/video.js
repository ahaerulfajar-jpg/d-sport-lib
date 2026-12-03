//video pembelajaran
const cardsPerPage = 6;
                let currentPage = 1;
                let activeClassFilter = 'all';

                const videoSearch = document.getElementById('videoSearch');
                const videoSort = document.getElementById('videoSort');
                const filterButtons = document.querySelectorAll('.filter-btn');
                const videoGrid = document.getElementById('videoGrid');
                const pagination = document.getElementById('videoPagination');
                const emptyState = document.getElementById('emptyVideoState');

                function allVideoCards() {
                    return Array.from(
                        videoGrid.querySelectorAll('.video-card')
                    );
                }

                function filteredVideoCards() {

                    const keyword = (
                        videoSearch && videoSearch.value || ''
                    ).trim().toLowerCase();

                    let cards = allVideoCards().filter(card => {

                        const title =
                            card.dataset.title || '';

                        const description =
                            card.dataset.description || '';

                        const cardClass =
                            card.dataset.class || '';

                        const matchesKeyword =
                            keyword === ''
                            || title.includes(keyword)
                            || description.includes(keyword);

                        const matchesClass =
                            activeClassFilter === 'all'
                            || cardClass === activeClassFilter;

                        return matchesKeyword && matchesClass;

                    });

                    const sortValue =
                        videoSort && videoSort.value || 'newest';

                    cards.sort((a, b) => {

                        if (sortValue === 'oldest') {
                            return Number(a.dataset.created)
                                - Number(b.dataset.created);
                        }

                        if (sortValue === 'az') {
                            return (a.dataset.title || '')
                                .localeCompare(b.dataset.title || '');
                        }

                        if (sortValue === 'za') {
                            return (b.dataset.title || '')
                                .localeCompare(a.dataset.title || '');
                        }

                        return Number(b.dataset.created)
                            - Number(a.dataset.created);

                    });

                    return cards;
                }

                function renderVideos() {

                    const allCards = allVideoCards();

                    allCards.forEach(card => {
                        card.style.display = 'none';
                    });

                    const cards = filteredVideoCards();

                    const totalPages =
                        Math.max(
                            1,
                            Math.ceil(cards.length / cardsPerPage)
                        );

                    if (currentPage > totalPages) {
                        currentPage = totalPages;
                    }

                    const start =
                        (currentPage - 1) * cardsPerPage;

                    const end =
                        start + cardsPerPage;

                    cards
                        .slice(start, end)
                        .forEach(card => {
                            card.style.display = '';
                            videoGrid.appendChild(card);
                        });

                    emptyState.style.display =
                        cards.length === 0
                        ? 'flex'
                        : 'none';

                    renderPagination(
                        totalPages,
                        cards.length
                    );
                }

                function renderPagination(totalPages, totalItems) {

                    pagination.innerHTML = '';

                    if (totalItems === 0) {
                        return;
                    }

                    const prev =
                        document.createElement('button');

                    prev.className =
                        'page-btn'
                        + (currentPage === 1
                            ? ' disabled'
                            : '');

                    prev.innerHTML =
                        '<i class="fa-solid fa-chevron-left"></i>';

                    prev.disabled =
                        currentPage === 1;

                    prev.addEventListener('click', () => {
                        if (currentPage > 1) {
                            currentPage--;
                            renderVideos();
                            scrollToVideoGrid();
                        }
                    });

                    pagination.appendChild(prev);

                    let pages = [];

                    if (totalPages <= 6) {

                        pages =
                            Array.from(
                                {length: totalPages},
                                (_, i) => i + 1
                            );

                    } else {

                        pages = [
                            1,
                            2,
                            3,
                            '...',
                            totalPages
                        ];

                        if (
                            currentPage > 3
                            && currentPage < totalPages
                        ) {
                            pages = [
                                1,
                                '...',
                                currentPage,
                                '...',
                                totalPages
                            ];
                        }
                    }

                    pages.forEach(page => {

                        if (page === '...') {

                            const dots =
                                document.createElement('span');

                            dots.textContent = '...';

                            pagination.appendChild(dots);

                            return;
                        }

                        const button =
                            document.createElement('button');

                        button.className =
                            'page-btn'
                            + (page === currentPage
                                ? ' active'
                                : '');

                        button.textContent = page;

                        button.addEventListener(
                            'click',
                            () => {
                                currentPage = page;
                                renderVideos();
                                scrollToVideoGrid();
                            }
                        );

                        pagination.appendChild(button);

                    });

                    const next =
                        document.createElement('button');

                    next.className =
                        'page-btn'
                        + (currentPage === totalPages
                            ? ' disabled'
                            : '');

                    next.innerHTML =
                        '<i class="fa-solid fa-chevron-right"></i>';

                    next.disabled =
                        currentPage === totalPages;

                    next.addEventListener('click', () => {
                        if (currentPage < totalPages) {
                            currentPage++;
                            renderVideos();
                            scrollToVideoGrid();
                        }
                    });

                    pagination.appendChild(next);
                }

                function scrollToVideoGrid() {
                    var resultInfo = document.querySelector('.result-info');

                    if (resultInfo && resultInfo.scrollIntoView) {
                        resultInfo.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }

                if (videoSearch) {
                    videoSearch.addEventListener(
                        'input',
                        function () {
                            currentPage = 1;
                            renderVideos();
                        }
                    );
                }

                if (videoSort) {
                    videoSort.addEventListener(
                        'change',
                        function () {
                            currentPage = 1;
                            renderVideos();
                        }
                    );
                }

                filterButtons.forEach(button => {

                    button.addEventListener(
                        'click',
                        () => {

                            filterButtons.forEach(btn =>
                                btn.classList.remove('active')
                            );

                            button.classList.add('active');

                            activeClassFilter =
                                button.dataset.class || 'all';

                            currentPage = 1;

                            renderVideos();
                        }
                    );

                });

                function incrementVideoView(idVideo) {
                    const body = 'id_video=' + encodeURIComponent(idVideo);

                    if (navigator.sendBeacon) {
                        const blob = new Blob(
                            [body],
                            {type: 'application/x-www-form-urlencoded'}
                        );
                        navigator.sendBeacon('video_view_count.php', blob);
                    } else {
                        fetch('video_view_count.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: body,
                            keepalive: true
                        }).catch(() => {});
                    }

                    const counter = document.getElementById('viewCount' + idVideo);
                    if (counter) {
                        const current = Number(
                            counter.textContent.replace(/\./g,'').replace(/,/g,'')
                        ) || 0;
                        counter.textContent = new Intl.NumberFormat('id-ID').format(current + 1);
                    }
                }

                function openVideoPlayer(idVideo, embedUrl, youtubeUrl, title) {
                    if (!youtubeUrl) {
                        alert('Link YouTube video belum valid. Silakan minta guru memperbarui link video.');
                        return;
                    }

                    if (!embedUrl) {
                        incrementVideoView(idVideo);
                        window.open(youtubeUrl, '_blank', 'noopener,noreferrer');
                        return;
                    }

                    const modal = document.getElementById('videoPlayerModal');
                    const frame = document.getElementById('videoPlayerFrame');
                    const titleElement = document.getElementById('videoPlayerTitle');
                    const youtubeLink = document.getElementById('youtubeDirectLink');

                    titleElement.textContent = title || 'Video Pembelajaran';
                    youtubeLink.href = youtubeUrl;
                    youtubeLink.dataset.idVideo = idVideo;

                    frame.src = embedUrl + (embedUrl.includes('?') ? '&' : '?') + 'autoplay=1';
                    modal.classList.add('show');
                    document.body.classList.add('modal-open');

                    incrementVideoView(idVideo);
                }
                document.querySelectorAll('.js-play-video').forEach(button => {
                    button.addEventListener('click', function(event) {
                        event.preventDefault();
                        openVideoPlayer(
                            Number(this.dataset.idVideo),
                            this.dataset.embed || '',
                            this.dataset.youtube || '',
                            this.dataset.title || ''
                        );
                    });
                });
                function closeVideoPlayer() {

                    const modal =
                        document.getElementById(
                            'videoPlayerModal'
                        );

                    const frame =
                        document.getElementById(
                            'videoPlayerFrame'
                        );

                    modal.classList.remove('show');

                    frame.src = '';

                    document.body.classList.remove(
                        'modal-open'
                    );
                }
                var playerModal = document.getElementById('videoPlayerModal');

                if (playerModal) {
                    playerModal.addEventListener(
                        'click',
                        function(event) {

                            if (event.target === this) {
                                closeVideoPlayer();
                            }
                        }
                    );
                }
                document.addEventListener(
                    'keydown',
                    event => {

                        if (event.key === 'Escape') {
                            closeVideoPlayer();
                        }
                    }
                );
                renderVideos();

// ======================================================
// TAMPILAN MOBILE - VIDEO PEMBELAJARAN
//
// Sidebar off-canvas / tombol hamburger dijalankan oleh
// js/dashboard.js (satu-satunya listener #menuToggle).
// Bagian ini hanya menambahkan:
//   1. Scroll horizontal chip filter (wheel + drag + sentuh)
//   2. Auto scroll halus ke daftar hasil saat filter diubah
// ======================================================
(function () {
    'use strict';

    /*
       Pengaman anti-duplikasi: cukup satu kali init per
       halaman, supaya listener tidak terpasang dua kali.
    */
    if (window.__videoMobileInit === true) {
        return;
    }

    window.__videoMobileInit = true;

    var MOBILE_BREAKPOINT = 800;

    function isMobile() {
        return window.innerWidth <= MOBILE_BREAKPOINT;
    }


    /* ==================================================
       1. SCROLL HORIZONTAL CHIP FILTER (.filter-left)
       Sentuh jalan natural dari CSS (overflow-x: auto).
       Bagian ini menambahkan roda mouse → horizontal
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


    function initFilterScroll() {
        var strips = document.querySelectorAll('.filter-left');

        Array.prototype.forEach.call(strips, setupFilterStrip);
    }


    /* ==================================================
       2. AUTO SCROLL KE DAFTAR HASIL
       Di layar kecil, saat chip filter / urutan diubah,
       halaman digulir halus ke arah bawah menuju daftar
       video.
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


    function initAutoScrollToResults() {

        var buttons = document.querySelectorAll('.filter-btn');

        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                window.setTimeout(scrollToResults, 80);
            });
        });

        var sortSelect = document.getElementById('videoSort');

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                window.setTimeout(scrollToResults, 80);
            });
        }
    }


    function initMobileVideo() {
        initFilterScroll();
        initAutoScrollToResults();
    }


    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileVideo);
    } else {
        initMobileVideo();
    }

})();