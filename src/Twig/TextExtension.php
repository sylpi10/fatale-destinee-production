<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class TextExtension
{
    /**
     * Splits a text typed in the admin into paragraphs, on blank lines.
     *
     * @return list<string>
     */
    #[AsTwigFilter('paragraphs')]
    public function paragraphs(?string $text): array
    {
        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R\s*\R/', (string) $text) ?: []),
            static fn (string $paragraph): bool => '' !== $paragraph,
        ));
    }

    /**
     * A text typed in the admin, as one line cut at a word, for a meta description
     * (search engines show about 155 characters).
     */
    #[AsTwigFilter('excerpt')]
    public function excerpt(?string $text, int $length = 155): string
    {
        // Rich text from the admin editor: a tag between two paragraphs must leave a space.
        $text = (string) preg_replace('#<(script|style)\b.*?</\1>#is', '', (string) $text);
        $text = strip_tags((string) preg_replace('#<(br|/?(div|p|li|h\d|blockquote))\b[^>]*>#i', ' ', $text));
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, \ENT_QUOTES | \ENT_HTML5)));
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        $cut = mb_substr($text, 0, $length - 1);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim(false === $lastSpace ? $cut : mb_substr($cut, 0, $lastSpace), ' ,;:.–-').'…';
    }
}
