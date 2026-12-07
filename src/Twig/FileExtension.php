<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Helpers for the files of the "Espace pro" that programmers download.
 */
final class FileExtension
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')] private readonly string $publicDir,
    ) {
    }

    /**
     * Name given to a downloaded upload: the original name without the random hash added
     * at upload ("girouette-credit-photo-x-0cd7…a7.jpg" => "girouette-credit-photo-x.jpg"),
     * so the photographer's credit stays in it.
     */
    #[AsTwigFilter('download_name')]
    public function downloadName(string $file): string
    {
        return (string) preg_replace('/-[0-9a-f]{40}(?=\.[^.]+$)/', '', basename($file));
    }

    /**
     * Format and size of an uploaded file, e.g. "JPEG · 3000 × 2000 px · 4,2 Mo".
     */
    #[AsTwigFunction('file_details')]
    public function fileDetails(string $path): string
    {
        $path = $this->publicDir.'/'.ltrim($path, '/');
        $details = [strtoupper(match ($extension = strtolower(pathinfo($path, \PATHINFO_EXTENSION))) {
            'jpg' => 'jpeg',
            default => $extension,
        })];

        $image = @getimagesize($path);
        if (false !== $image) {
            $details[] = \sprintf('%d × %d px', $image[0], $image[1]);
        }

        $bytes = @filesize($path);
        if (false !== $bytes) {
            $details[] = $bytes >= 1_000_000
                ? str_replace('.', ',', \sprintf('%.1f Mo', $bytes / 1_000_000))
                : \sprintf('%d Ko', max(1, round($bytes / 1000)));
        }

        return implode(' · ', $details);
    }
}
