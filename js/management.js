//upload modul
function openModal(){
document.getElementById("uploadModal")
.style.display="flex";
}

function closeModal(){
document.getElementById("uploadModal")
.style.display="none";
}

//edit modul
function openEditModal(button){

    const data =
    JSON.parse(
        button.dataset.modul
    );

    document.getElementById(
        "edit_id_modul"
    ).value =
    data.id_modul;

    document.getElementById(
        "edit_judul"
    ).value =
    data.judul_modul;

    document.getElementById(
        "edit_deskripsi"
    ).value =
    data.deskripsi;

    document.getElementById(
        "edit_kelas"
    ).value =
    data.id_kelas;

    const perluDiajukanUlang =
        data.status === 'publish'
        || data.status === 'pending'
        || (data.status === 'draft' && String(data.alasan_tolak || '').trim() !== '');

    document.getElementById("edit_status").value =
        perluDiajukanUlang ? 'pending' : 'draft';

    document.getElementById(
        "edit_file_name"
    ).textContent =
    data.file_modul;

    document.getElementById(
        "editModal"
    ).style.display =
    "flex";

}

function closeEditModal(){
    document.getElementById(
        "editModal"
    ).style.display =
    "none";
}

window.addEventListener(
    "click",
    function(event){
        const modal =
        document.getElementById(
            "editModal"
        );
        if(
            event.target
            ===
            modal
        ){
            closeEditModal();
        }
    }
);

//kelola video
function openAddVideoModal(){ document.getElementById('addVideoModal').classList.add('show'); }
function closeAddVideoModal(){ document.getElementById('addVideoModal').classList.remove('show'); }

function openEditVideoModal(button){
    const data = JSON.parse(button.dataset.video);
    document.getElementById('edit_id_video').value = data.id_video || '';
    document.getElementById('edit_judul_video').value = data.judul_video || '';
    document.getElementById('edit_deskripsi_video').value = data.deskripsi || '';
    document.getElementById('edit_id_kelas').value = data.id_kelas || '';
    document.getElementById('edit_durasi_video').value = data.durasi || '';
    document.getElementById('edit_link_video').value = data.link_video || '';
    const perluDiajukanUlang =
        data.status === 'publish'
        || data.status === 'pending'
        || (data.status === 'draft' && String(data.alasan_tolak || '').trim() !== '');

    document.getElementById('edit_status_video').value =
        perluDiajukanUlang ? 'pending' : 'draft';
    document.getElementById('editVideoModal').classList.add('show');
}
function closeEditVideoModal(){ document.getElementById('editVideoModal').classList.remove('show'); }

function openPreviewVideo(embedUrl, youtubeUrl, title){
    if(!embedUrl){
        alert('Link YouTube video tidak valid. Silakan edit video terlebih dahulu.');
        return;
    }
    document.getElementById('previewVideoTitle').textContent = title || 'Video Pembelajaran';
    document.getElementById('previewVideoFrame').src = embedUrl + (embedUrl.includes('?') ? '&' : '?') + 'autoplay=1';
    document.getElementById('previewYoutubeLink').href = youtubeUrl || '#';
    document.getElementById('previewVideoModal').classList.add('show');
}
function closePreviewVideo(){
    document.getElementById('previewVideoModal').classList.remove('show');
    document.getElementById('previewVideoFrame').src = '';
}

['addVideoModal','editVideoModal','previewVideoModal'].forEach(function(id){
    const modal = document.getElementById(id);
    modal.addEventListener('click', function(e){
        if(e.target === modal){
            if(id === 'addVideoModal') closeAddVideoModal();
            if(id === 'editVideoModal') closeEditVideoModal();
            if(id === 'previewVideoModal') closePreviewVideo();
        }
    });
});

// Search + filter tanpa mengubah struktur tabel
const searchInput = document.getElementById('videoSearch');
const classFilter = document.getElementById('videoClassFilter');
const statusFilter = document.getElementById('videoStatusFilter');
function filterVideoRows(){
    const q = (searchInput.value || '').toLowerCase().trim();
    const k = classFilter.value;
    const s = statusFilter.value;
    let visible = 0;
    document.querySelectorAll('.video-row').forEach(function(row){
        const okTitle = !q || (row.dataset.title || '').includes(q);
        const okClass = !k || row.dataset.class === k;
        const okStatus = !s || row.dataset.status === s;
        const show = okTitle && okClass && okStatus;
        row.style.display = show ? '' : 'none';
        if(show) visible++;
    });
    document.getElementById('videoResultCount').textContent = 'Menampilkan ' + visible + ' video';
}
searchInput.addEventListener('input', filterVideoRows);
classFilter.addEventListener('change', filterVideoRows);
statusFilter.addEventListener('change', filterVideoRows);