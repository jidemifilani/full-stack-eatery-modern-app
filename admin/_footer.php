    </div><!-- /.admin-content -->
</div><!-- /.admin-main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sidebar toggle
const toggle  = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('adminSidebar');
const overlay = document.getElementById('sidebarOverlay');

if (toggle) {
    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });
}
if (overlay) {
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    });
}

// Image preview helper
function previewImage(input, previewId) {
    const file = input.files[0];
    if (!file) return;
    const box = document.getElementById(previewId);
    if (!box) return;
    const img = box.querySelector('img');
    const ph  = box.querySelector('.placeholder');
    const url = URL.createObjectURL(file);
    if (img) { img.src = url; img.style.display = 'block'; }
    if (ph)  { ph.style.display = 'none'; }
}

// Confirm dialogs
document.addEventListener('click', e => {
    const btn = e.target.closest('[data-confirm]');
    if (btn && !confirm(btn.dataset.confirm)) e.preventDefault();
});

// Color picker sync
document.querySelectorAll('.color-pair').forEach(pair => {
    const picker = pair.querySelector('input[type="color"]');
    const text   = pair.querySelector('input[type="text"]');
    if (!picker || !text) return;
    picker.addEventListener('input', () => text.value = picker.value);
    text.addEventListener('input', () => {
        if (/^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value;
    });
});
</script>
<?= $extraScripts ?? '' ?>
</body>
</html>
