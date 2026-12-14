document.documentElement.classList.add('js');

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#main-nav');

function setMenu(open) {
    if (!menu || !nav) return;
    nav.classList.toggle('is-open', open);
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
}

menu?.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu?.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        menu.focus();
    }
});
document.addEventListener('click', (event) => {
    if (
        menu?.getAttribute('aria-expanded') === 'true' &&
        !nav.contains(event.target) &&
        !menu.contains(event.target)
    ) {
        setMenu(false);
    }
});

document.querySelector('[data-dismiss]')?.addEventListener('click', (event) => {
    event.currentTarget.closest('.notice').remove();
});

function renderMedia(stage, category, source, title) {
    const tags = { image: 'img', video: 'video', audio: 'audio', pdf: 'iframe' };
    const player = document.createElement(tags[category] || 'iframe');
    player.src = source;
    if (category === 'image') {
        player.alt = title;
    } else if (category === 'pdf') {
        player.title = title;
    } else {
        player.controls = true;
        player.preload = 'metadata';
        if (category === 'video') player.playsInline = true;
    }
    stage.replaceChildren(player);
}

const mediaDialog = document.querySelector('#media-dialog');
const galleryPreview = document.querySelector('#gallery-preview');
const deleteDialog = document.querySelector('#delete-dialog');

document.querySelectorAll('[data-preview]').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const { title, description, category, date, mime, edit } = link.dataset;
        document.querySelector('#preview-title').textContent = title;
        const descEl = document.querySelector('#preview-description');
        descEl.textContent = description;
        descEl.hidden = !description;
        document.querySelector('#preview-meta').textContent = mime + ' · ' + date;
        document.querySelector('#preview-source').href = link.href;
        document.querySelector('#preview-edit').href = edit;
        renderMedia(galleryPreview, category, link.href, title);
        mediaDialog.showModal();
    });
});
mediaDialog?.addEventListener('close', () => galleryPreview.replaceChildren());

document.querySelectorAll('[data-delete]').forEach((button) => {
    button.addEventListener('click', () => {
        document.querySelector('#delete-id').value = button.dataset.delete;
        document.querySelector('#delete-description').textContent =
            '“' + button.dataset.title + '” beserta berkas fisiknya akan dihapus permanen dari Monolith.';
        deleteDialog.showModal();
    });
});

document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});
document.querySelectorAll('dialog [data-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog').close());
});

const input = document.querySelector('#file');
if (input) {
    const dropzone = document.querySelector('#dropzone');
    const preview = document.querySelector('#file-preview');
    const stage = document.querySelector('#upload-preview');
    const error = document.querySelector('#file-error');
    const maxSize = Number(input.dataset.max);
    const categories = {
        jpg: 'image', jpeg: 'image', png: 'image', gif: 'image', webp: 'image',
        mp4: 'video', mp3: 'audio', wav: 'audio', pdf: 'pdf',
    };
    let objectUrl;

    function showFile(file, message = '') {
        stage.replaceChildren();
        preview.hidden = true;
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = undefined;
        }

        const extension = file?.name.split('.').pop().toLowerCase();
        const category = Object.prototype.hasOwnProperty.call(categories, extension) ? categories[extension] : null;
        if (file && (!category || !file.name.includes('.'))) {
            message = 'Format tidak didukung. Pilih JPG, PNG, GIF, WebP, MP4, MP3, WAV, atau PDF.';
        } else if (file && file.size === 0) {
            message = 'File kosong. Pilih file yang berisi data.';
        } else if (file && file.size > maxSize) {
            message = 'Ukuran file melebihi batas ' + input.dataset.maxLabel + '.';
        }

        error.textContent = message;
        error.hidden = !message;
        if (message) {
            input.value = '';
            return;
        }
        if (!file) return;

        const data = category === 'pdf' ? file.slice(0, file.size, 'application/pdf') : file;
        objectUrl = URL.createObjectURL(data);
        document.querySelector('#picked-name').textContent = file.name;
        const size = file.size >= 1048576 ? file.size / 1048576 : file.size / 1024;
        document.querySelector('#picked-size').textContent =
            new Intl.NumberFormat('id', { maximumFractionDigits: 2 }).format(size) + (file.size >= 1048576 ? ' MB' : ' KB');
        renderMedia(stage, category, objectUrl, file.name);
        preview.hidden = false;
    }

    input.addEventListener('change', () => showFile(input.files[0]));
    document.querySelector('#clear-file').addEventListener('click', () => {
        input.value = '';
        showFile();
        input.focus();
    });

    dropzone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropzone.classList.add('is-dragging');
    });
    dropzone.addEventListener('dragleave', (event) => {
        if (!dropzone.contains(event.relatedTarget)) dropzone.classList.remove('is-dragging');
    });
    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropzone.classList.remove('is-dragging');
        const files = event.dataTransfer?.files;
        if (files?.length !== 1) {
            showFile(null, 'Pilih satu file untuk setiap unggahan.');
            return;
        }
        try {
            input.files = files;
        } catch {
            showFile(null, 'File gagal dipilih melalui tarik-lepas. Gunakan tombol pilih file.');
            return;
        }
        showFile(input.files[0]);
    });
}
