/*
|--------------------------------------------------------------------------
| KELOLA GALERI — popup unggah + pratinjau foto
|--------------------------------------------------------------------------
| Dipakai oleh halaman guru/kelolagaleri.php. Galeri murni foto:
| cukup pilih foto, lalu unggah.
*/
document.addEventListener('DOMContentLoaded', function () {

    const addModal = document.getElementById('addGaleriModal');

    window.openAddGaleriModal = function () {
        if (addModal) addModal.classList.add('show');
    };

    window.closeAddGaleriModal = function () {
        if (addModal) addModal.classList.remove('show');
    };

    if (addModal) {
        addModal.addEventListener('click', function (event) {
            if (event.target === addModal) {
                addModal.classList.remove('show');
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && addModal) {
            addModal.classList.remove('show');
        }
    });

    /* Pratinjau foto sebelum diunggah. */
    const input = document.getElementById('addGaleriFile');
    const preview = document.getElementById('addGaleriPreview');

    if (input && preview) {
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            const img = preview.querySelector('img');

            if (!file || !img) {
                preview.hidden = true;
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                preview.hidden = false;
            };
            reader.readAsDataURL(file);
        });
    }
});
