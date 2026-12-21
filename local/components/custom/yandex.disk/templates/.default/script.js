function ydOpenFolderModal() {
    const modal = document.getElementById('yd-folder-modal');
    const input = document.getElementById('yd-folder-input');
    modal.classList.add('is-open');
    input.focus();
    input.select();
}

function ydOpenRenameModal(btn) {
    const name = btn.dataset.name;
    document.getElementById('yd-rename-old-name').value = name;
    const input = document.getElementById('yd-rename-new-name');
    input.value = name;

    document.getElementById('yd-rename-modal').classList.add('is-open');
    input.focus();
    input.select();
}

function ydOpenMoveModal(btn) {
    const name = btn.dataset.name;
    const subPath = btn.dataset.subpath;
    const select = document.getElementById('yd-move-target-dir');

    document.getElementById('yd-move-title-name').textContent = name;
    document.getElementById('yd-move-old-name').value = name;
    document.getElementById('yd-move-new-name').value = name;

    // Блокируем саму перемещаемую папку в списке назначения
    Array.from(select.options).forEach(opt => {
        opt.disabled = (opt.value !== '' && opt.value === subPath);
    });

    document.getElementById('yd-move-modal').classList.add('is-open');
}

function ydCloseModals() {
    document.querySelectorAll('.yd-modal-backdrop').forEach(m => m.classList.remove('is-open'));
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') ydCloseModals();
});