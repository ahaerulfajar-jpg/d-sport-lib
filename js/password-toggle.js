// Tampilkan / sembunyikan isi kolom password.
document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
        const target = document.getElementById(this.dataset.target);
        const icon = this.querySelector('i');

        if (!target) return;

        const akanDitampilkan = target.type === 'password';

        target.type = akanDitampilkan ? 'text' : 'password';
        this.setAttribute('aria-pressed', akanDitampilkan ? 'true' : 'false');
        this.setAttribute(
            'aria-label',
            akanDitampilkan ? 'Sembunyikan password' : 'Tampilkan password'
        );

        if (icon) {
            icon.classList.toggle('fa-eye', !akanDitampilkan);
            icon.classList.toggle('fa-eye-slash', akanDitampilkan);
        }
    });
});
