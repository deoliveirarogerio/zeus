<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

/**
 * Imagens enviadas pelo painel (seção 10.1): converte para WebP e gera vários tamanhos.
 *
 * Guarda no banco só a "base" (ex.: `products/9f1c…`); os arquivos ficam em
 * `products/9f1c…-400.webp`, `-800.webp` e `-1200.webp`. A imagem nunca é ampliada:
 * se o original for menor, as larguras maiores repetem o tamanho original.
 */
class ImageService
{
    public const WIDTHS = [400, 800, 1200];

    public const QUALITY = 82;

    public function disk(): string
    {
        return config('site.media_disk', 'public');
    }

    /**
     * @param  list<int>  $widths
     */
    public function store(UploadedFile $file, string $directory, array $widths = self::WIDTHS): string
    {
        $base = trim($directory, '/').'/'.Str::uuid()->toString();
        $manager = ImageManager::gd();

        foreach ($widths as $width) {
            $encoded = $manager->read($file->getRealPath())->scaleDown(width: $width)->toWebp(quality: self::QUALITY);
            Storage::disk($this->disk())->put("{$base}-{$width}.webp", (string) $encoded);
        }

        return $base;
    }

    public function delete(?string $base, array $widths = self::WIDTHS): void
    {
        if (! $base) {
            return;
        }

        Storage::disk($this->disk())->delete(array_map(fn (int $w) => "{$base}-{$w}.webp", $widths));
    }

    public function url(string $base, int $width = 800): string
    {
        return Storage::disk($this->disk())->url("{$base}-{$width}.webp");
    }

    /**
     * @param  list<int>  $widths
     */
    public function srcset(string $base, array $widths = self::WIDTHS): string
    {
        return collect($widths)->map(fn (int $w) => $this->url($base, $w)." {$w}w")->implode(', ');
    }
}
