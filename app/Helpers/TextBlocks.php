<?php

namespace App\Helpers;

/**
 * Turns the plain text typed in the back office into paragraphs and bullet lists for a page:
 * one line is one paragraph, a line that starts with "- " is a bullet, empty lines are skipped.
 */
class TextBlocks
{
    /**
     * @return list<array{type: 'p'|'ul', items: list<string>}>
     */
    public static function parse(string $text): array
    {
        $blocks = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^[-•]\s+(.+)$/u', $line, $match)) {
                $last = array_key_last($blocks);
                if ($last !== null && $blocks[$last]['type'] === 'ul') {
                    $blocks[$last]['items'][] = $match[1];
                } else {
                    $blocks[] = ['type' => 'ul', 'items' => [$match[1]]];
                }

                continue;
            }

            $blocks[] = ['type' => 'p', 'items' => [$line]];
        }

        return $blocks;
    }

    /**
     * Link target of a contact line: mailto: for an email address, tel: for a phone number, else null.
     */
    public static function contactLink(string $line): ?string
    {
        $line = trim($line);

        if (filter_var($line, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:'.$line;
        }

        if (preg_match('/^\+?[0-9][0-9\s\-().]{5,}$/', $line)) {
            return 'tel:'.preg_replace('/[^0-9+]/', '', $line);
        }

        return null;
    }
}
