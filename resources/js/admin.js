// resources/js/admin.js
// Entry ของหลังบ้าน (admin) - AdminLTE v4 (ESM, ไม่มี jQuery) + Bootstrap JS bundle
// TinyMCE หลดแบบ dynamic import เพาะหน้าที่มีฟอรม rich text

import * as bootstrap from 'bootstrap';
import 'admin-lte';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach((el) => new bootstrap.Popover(el));

    // Forms with data-confirm="message" (delete buttons) ask before sending. Replaces inline onsubmit, which the CSP blocks.
    document.addEventListener('submit', (event) => {
        const message = event.target.dataset?.confirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    // News form: show the text editor or the PDF box of every language, by the chosen content type
    const contentTypes = document.querySelectorAll('input[name="content_type"]');
    if (contentTypes.length) {
        const syncContentMode = () => {
            const mode = document.querySelector('input[name="content_type"]:checked')?.value ?? 'text';
            document.querySelectorAll('[data-content-mode]').forEach((box) => box.classList.toggle('d-none', box.dataset.contentMode !== mode));
        };
        contentTypes.forEach((radio) => radio.addEventListener('change', syncContentMode));
        syncContentMode();
    }

    // A switch with data-autosubmit sends its form as soon as it changes (inline onchange is blocked by the CSP)
    document.querySelectorAll('input[data-autosubmit]').forEach((input) => {
        input.addEventListener('change', () => input.form?.submit());
    });

    // One setting shown in several places (a switch repeated in each language tab): the copies follow the one that was changed
    document.querySelectorAll('input[data-sync-switch]').forEach((input) => {
        input.addEventListener('change', () => {
            document.querySelectorAll('input[data-sync-switch]').forEach((other) => {
                if (other.dataset.syncSwitch === input.dataset.syncSwitch) {
                    other.checked = input.checked;
                }
            });
        });
    });

    // File inputs that take several files: the browser only says "N files", so list the chosen file names under the input
    document.querySelectorAll('input[type="file"][multiple]').forEach((input) => {
        const list = document.createElement('ul');
        list.className = 'small text-muted mb-2 ps-3 d-none';
        input.insertAdjacentElement('afterend', list);

        input.addEventListener('change', () => {
            list.replaceChildren(...Array.from(input.files).map((file) => {
                const item = document.createElement('li');
                item.textContent = file.name;
                return item;
            }));
            list.classList.toggle('d-none', input.files.length === 0);
        });
    });

    // Permission group page: the "select all" box ticks every menu
    const selectAllMenus = document.getElementById('selectAllMenus');
    selectAllMenus?.addEventListener('change', () => {
        document.querySelectorAll('.menu-checkbox').forEach((checkbox) => {
            checkbox.checked = selectAllMenus.checked;
        });
    });

    // ปุ่มแสดง/ซ่อนรหัสผ่าน (เช่นในหน้า admin.auth.login)
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.querySelector(button.dataset.passwordToggle);
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.querySelector('i')?.classList.toggle('bi-eye', showing);
            button.querySelector('i')?.classList.toggle('bi-eye-slash', !showing);
        });
    });

    if (document.querySelector('.rich-editor')) {
        import('tinymce/tinymce').then(async ({ default: tinymce }) => {
            await import('tinymce/icons/default');
            await import('tinymce/themes/silver');
            await import('tinymce/models/dom');
            await import('tinymce/plugins/link');
            await import('tinymce/plugins/lists');
            await import('tinymce/plugins/table');
            await import('tinymce/plugins/image');
            await import('tinymce/plugins/code');
            await import('tinymce/plugins/advlist');
            await import('tinymce/plugins/charmap');
            await import('tinymce/plugins/searchreplace');
            await import('tinymce/plugins/fullscreen');
            await import('tinymce/plugins/wordcount');

            tinymce.init({
                selector: '.rich-editor',
                license_key: 'gpl',
                height: 420,
                menubar: false,
                // Skin files are copied to public/tinymce (copied from node_modules/tinymce/skins), loaded by URL
                skin_url: '/tinymce/skins/ui/oxide',
                content_css: ['/tinymce/skins/content/default/content.min.css', '/tinymce/noto-sans-thai.css'],
                content_style: "body { font-family: 'Noto Sans Thai', system-ui, sans-serif; }",
                branding: false,
                promotion: false,
                // Images inserted in the editor are uploaded to the feature folder (data-upload-feature on the textarea)
                automatic_uploads: true,
                images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {
                    const body = new FormData();
                    body.append('file', blobInfo.blob(), blobInfo.filename());
                    body.append('feature', document.querySelector('.rich-editor')?.dataset.uploadFeature ?? '');
                    fetch('/admin/editor/image', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '', Accept: 'application/json' },
                        body,
                        credentials: 'same-origin',
                    })
                        .then((response) => (response.ok ? response.json() : Promise.reject(new Error('Upload failed (' + response.status + ')'))))
                        .then((json) => resolve(json.location))
                        .catch((error) => reject({ message: error.message, remove: true }));
                }),                relative_urls: false,
                convert_urls: false,
                plugins: 'link lists advlist table image code charmap searchreplace fullscreen wordcount',
                toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough subscript superscript | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote hr | link image table charmap | searchreplace removeformat | code fullscreen',
            });
        });
    }
});
