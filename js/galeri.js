/*
|--------------------------------------------------------------------------
| GALERI SARANA PRASARANA — lightbox foto
|--------------------------------------------------------------------------
| Dipakai oleh halaman publik galeri.php. Galeri murni foto: tanpa
| pencarian, filter, atau keterangan apa pun.
*/
document.addEventListener('DOMContentLoaded', function () {
    const lightbox = document.getElementById('galeriLightbox');
    const lightboxImg = document.getElementById('galeriLightboxImg');
    const lightboxClose = document.getElementById('galeriLightboxClose');

    function openLightbox(photo) {
        if (!lightbox || !lightboxImg) return;

        lightboxImg.src = photo.dataset.galeriSrc || '';
        lightboxImg.alt = photo.dataset.galeriAlt || '';

        lightbox.classList.add('show');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeLightbox() {
        if (!lightbox) return;

        lightbox.classList.remove('show');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');

        if (lightboxImg) {
            lightboxImg.src = '';
        }
    }

    document.querySelectorAll('[data-galeri-src]').forEach(photo => {
        photo.addEventListener('click', function () {
            openLightbox(photo);
        });
    });

    if (lightboxClose) {
        lightboxClose.addEventListener('click', closeLightbox);
    }

    if (lightbox) {
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) {
                closeLightbox();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeLightbox();
        }
    });
});
