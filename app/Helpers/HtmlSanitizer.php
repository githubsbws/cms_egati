<?php

namespace App\Helpers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans rich text (TinyMCE) on the server before it is saved. Only the tags
 * listed here survive, so the front office can print the saved HTML with {!! !!}.
 * Never trust the editor itself: a request can skip it and post anything.
 */
class HtmlSanitizer
{
    protected static ?SymfonySanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return self::sanitizer()->sanitize($html);
    }

    protected static function sanitizer(): SymfonySanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $config = new HtmlSanitizerConfig;
        foreach (['p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins', 'mark', 'small', 'sub', 'sup', 'span', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'blockquote', 'pre', 'code', 'figure', 'figcaption', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'colgroup'] as $tag) {
            $config = $config->allowElement($tag);
        }
        $cell = ['colspan', 'rowspan', 'scope', 'width', 'height', 'align', 'valign'];
        $config = $config
            ->allowElement('th', $cell)
            ->allowElement('td', $cell)
            ->allowElement('col', ['span', 'width'])
            ->allowElement('table', ['border', 'cellpadding', 'cellspacing', 'width', 'align'])
            ->allowElement('ol', ['start', 'type'])
            ->allowElement('a', ['href', 'title', 'target', 'name'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'align'])
            ->allowAttribute('style', '*')
            ->withAttributeSanitizer(new HtmlStyleSanitizer)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        return self::$sanitizer = new SymfonySanitizer($config);
    }
}
