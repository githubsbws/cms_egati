<?php

namespace App\Helpers;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps the inline style="" the editor writes (colour, size, alignment, indent, table borders, image float)
 * and drops everything else, so rich text cannot carry url(), position, z-index or other layout-breaking CSS.
 */
class HtmlStyleSanitizer implements AttributeSanitizerInterface
{
    /**
     * Allowed property => pattern its value must match.
     *
     * @var array<string, string>
     */
    protected const RULES = [
        'color' => '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|hsl)a?\([0-9\s,.%\/]+\))$/i',
        'background-color' => '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|hsl)a?\([0-9\s,.%\/]+\))$/i',
        'font-size' => '/^[0-9.]+(px|pt|em|rem|%)$|^(x-small|small|medium|large|x-large|xx-large)$/i',
        'font-family' => '/^[a-z0-9\s,\'"_-]+$/i',
        'font-weight' => '/^(normal|bold|bolder|lighter|[1-9]00)$/i',
        'font-style' => '/^(normal|italic|oblique)$/i',
        'line-height' => '/^[0-9.]+(px|pt|em|rem|%)?$/i',
        'text-align' => '/^(left|right|center|justify)$/i',
        'text-decoration' => '/^(none|underline|line-through|overline)(\s(none|underline|line-through|overline))*$/i',
        'text-decoration-line' => '/^(none|underline|line-through|overline)(\s(none|underline|line-through|overline))*$/i',
        'text-indent' => '/^-?[0-9.]+(px|pt|em|rem|%)$/i',
        'padding-left' => '/^[0-9.]+(px|pt|em|rem|%)$/i',
        'padding-right' => '/^[0-9.]+(px|pt|em|rem|%)$/i',
        'margin-left' => '/^(auto|-?[0-9.]+(px|pt|em|rem|%))$/i',
        'margin-right' => '/^(auto|-?[0-9.]+(px|pt|em|rem|%))$/i',
        'width' => '/^[0-9.]+(px|pt|em|rem|%)$/i',
        'height' => '/^[0-9.]+(px|pt|em|rem|%)$/i',
        'vertical-align' => '/^(top|middle|bottom|baseline|sub|super)$/i',
        'float' => '/^(left|right|none)$/i',
        'display' => '/^(block|inline|inline-block|table)$/i',
        'border' => '/^[a-z0-9\s#().,%-]+$/i',
        'border-width' => '/^[0-9.a-z\s]+$/i',
        'border-style' => '/^[a-z\s]+$/i',
        'border-color' => '/^[a-z0-9\s#().,%]+$/i',
        'border-collapse' => '/^(collapse|separate)$/i',
        'padding' => '/^[0-9.a-z%\s]+$/i',
        'margin' => '/^[0-9.a-z%\s-]+$/i',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $setting] = array_pad(explode(':', $declaration, 2), 2, '');
            $property = strtolower(trim($property));
            $setting = trim($setting);

            if ($setting !== '' && isset(self::RULES[$property]) && preg_match(self::RULES[$property], $setting) === 1) {
                $kept[] = "{$property}: {$setting}";
            }
        }

        return $kept === [] ? null : implode('; ', $kept);
    }
}
