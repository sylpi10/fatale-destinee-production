<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211153005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Show catchphrase and synopsis: plain text (blank line = new paragraph) to the rich editor\'s HTML.';
    }

    public function up(Schema $schema): void
    {
        $rows = $this->connection->fetchAllAssociative('SELECT id, catchphrase, synopsis FROM theater_show');
        foreach ($rows as $row) {
            $this->addSql(
                'UPDATE theater_show SET catchphrase = ?, synopsis = ? WHERE id = ?',
                [self::toHtml($row['catchphrase']), self::toHtml($row['synopsis']), $row['id']],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $rows = $this->connection->fetchAllAssociative('SELECT id, catchphrase, synopsis FROM theater_show');
        foreach ($rows as $row) {
            $this->addSql(
                'UPDATE theater_show SET catchphrase = ?, synopsis = ? WHERE id = ?',
                [self::toText($row['catchphrase']), self::toText($row['synopsis']), $row['id']],
            );
        }
    }

    /** Trix's own markup: one <div> per paragraph, an empty <div><br></div> between them. */
    private static function toHtml(?string $text): ?string
    {
        if (null === $text || '' === trim($text) || str_starts_with(ltrim($text), '<')) {
            return $text;
        }

        $paragraphs = array_filter(array_map(trim(...), preg_split('/\R\s*\R/', $text) ?: []), static fn (string $p): bool => '' !== $p);

        return implode('<div><br></div>', array_map(
            static fn (string $p): string => '<div>'.preg_replace('/\R/', '<br>', htmlspecialchars($p, \ENT_QUOTES | \ENT_HTML5)).'</div>',
            $paragraphs,
        ));
    }

    private static function toText(?string $html): ?string
    {
        if (null === $html) {
            return null;
        }

        $text = preg_replace(['#<div><br\s*/?></div>#i', '#<br\s*/?>#i', '#</(div|p|li|blockquote)>#i'], ["\n", "\n", "\n"], $html);

        return trim(html_entity_decode(strip_tags((string) $text), \ENT_QUOTES | \ENT_HTML5));
    }
}
