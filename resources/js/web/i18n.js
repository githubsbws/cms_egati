/* Labels for the front office scripts: read from <script type="application/json" id="web-i18n"> at the end of the page. */
try {
    window.WEB_I18N = JSON.parse(document.getElementById('web-i18n')?.textContent || '{}');
} catch {
    window.WEB_I18N = {};
}
