/* News pages: share button, photo lightbox, reveal animation, auto-submit filters. Labels come from window.WEB_I18N. */
import { createLightbox } from './lightbox';
import { revealOnScroll } from './reveal';

const T = (key) => window.WEB_I18N?.[key] ?? key;
function initArticle() {
    const images = [...document.querySelectorAll('[data-nr-image] img')].map((i) => i.src);
    document.getElementById('nr-share').onclick = async () => {
        const status = document.getElementById('nr-share-status');
        try {
            await navigator.clipboard.writeText(location.href);
            status.textContent = T('link_copied');
        } catch {
            status.textContent = T('copy_the_url_from_your');
        }
    };
    let lightbox;
    // The gallery dialog is built on first use and kept for the next openings
    const openGallery = (index, button) => {
        if (!lightbox) {
            const dialog = document.createElement('dialog');
            dialog.className = 'nr-lightbox';
            dialog.setAttribute('aria-label', T('event_gallery'));
            dialog.innerHTML = `<button type="button" class="nr-lightbox-close" aria-label="${T('close_gallery')}">×</button><img alt=""><div><button type="button" data-gallery-prev aria-label="${T('previous_photo')}">←</button><span role="status"></span><button type="button" data-gallery-next aria-label="${T('next_photo')}">→</button></div>`;
            document.body.append(dialog);
            lightbox = createLightbox(dialog, {
                count: images.length,
                prev: dialog.querySelector('[data-gallery-prev]'),
                next: dialog.querySelector('[data-gallery-next]'),
                closeButton: dialog.querySelector('.nr-lightbox-close'),
                render: (i) => {
                    dialog.querySelector('img').src = images[i];
                    dialog.querySelector('img').alt = T('event_photo') + ' ' + (i + 1);
                    dialog.querySelector('[role=status]').textContent = i + 1 + ' / ' + images.length;
                },
            });
        }
        lightbox.open(index, button);
    };
    document.querySelectorAll('[data-nr-image]').forEach((button) => {
        button.onclick = () => openGallery(Number(button.dataset.nrImage), button);
    });
}
function initVideoPage() {
    const v = document.getElementById('nr-video'),
        fallback = document.getElementById('nr-video-fallback'),
        sound = document.getElementById('nr-sound'),
        status = document.getElementById('nr-video-status');
    if (!v) return;
    v.muted = true;
    const tryPlay = () => {
        const p = v.play();
        if (p)
            p.catch(() => {
                if (v.isConnected) {
                    fallback.hidden = false;
                    status.textContent = T('select_play_to_start_the');
                }
            });
    };
    v.addEventListener('playing', () => {
        fallback.hidden = true;
    });
    v.addEventListener('error', () => {
        fallback.hidden = false;
        status.innerHTML =
            T('the_video_could_not_load') +
            `<a href="${v.querySelector('source')?.src ?? ''}" target="_blank" rel="noopener">${T('open_the_source_website')} ↗</a>`;
    });
    v.addEventListener('volumechange', () => {
        sound.setAttribute('aria-pressed', String(!v.muted));
        sound.innerHTML = T(v.muted ? 'turn_sound_on' : 'mute_video') + ' <span aria-hidden="true">♫</span>';
        status.textContent = T(v.muted ? 'video_sound_is_muted' : 'video_sound_is_on');
    });
    fallback.onclick = () => {
        if (v.error) v.load();
        tryPlay();
    };
    sound.onclick = () => {
        v.muted = !v.muted;
        if (v.paused) tryPlay();
    };
    tryPlay();
}
export function initNews() {
    if (document.getElementById('nr-share') || document.querySelector('[data-nr-image]')) initArticle();
    initVideoPage();
    document
        .querySelectorAll('[data-autosubmit]')
        .forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));
    revealOnScroll(
        document.querySelectorAll('.nr-featured,.nr-section-title,.nr-video-cta,.nr-video-next'),
        'nr-in-view',
        {
            prepareClass: 'nr-reveal',
        },
    );
}
