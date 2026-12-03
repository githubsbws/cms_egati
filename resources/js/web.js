// resources/js/web.js
// Front office entry. Plain JS ported from the design draft (no Bootstrap, no jQuery).
import './web/i18n'; // first: sets window.WEB_I18N before the other modules run
import { initAbout } from './web/about';
import { initBusiness } from './web/business';
import { initEventBanner } from './web/banner';
import { initContact } from './web/contact';
import { initCookieConsent } from './web/cookie';
import { initHeader } from './web/header';
import { initHome } from './web/home';
import { initNews } from './web/news';
import { initProcurement } from './web/procurement';
import { initResponsibility } from './web/responsibility';
import { initSitemap } from './web/sitemap';

const ready = () => {
    initHeader();
    initHome();
    initNews();
    initAbout();
    initBusiness();
    initEventBanner();
    initContact();
    initCookieConsent();
    initProcurement();
    initResponsibility();
    initSitemap();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', ready);
} else {
    ready();
}