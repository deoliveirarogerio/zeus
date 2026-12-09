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

    /** Imagem de compartilhamento (Open Graph): JPEG 1200×630, aceito por WhatsApp, Facebook, LinkedIn e X. */
    public const SHARE_WIDTH = 1200;

    public const SHARE_HEIGHT = 630;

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

    /**
     * Gera `{base}-share.jpg` recortada no centro em 1200×630 (proporção pedida pelas redes sociais).
     * WebP ainda não é exibido por todos os apps na prévia de links, por isso JPEG.
     *
     * @param  UploadedFile|string  $source  arquivo enviado ou caminho local de uma imagem já salva
     */
    public function storeShare(UploadedFile|string $source, string $base): void
    {
        $encoded = ImageManager::gd()->read($source instanceof UploadedFile ? $source->getRealPath() : $source)
            ->cover(self::SHARE_WIDTH, self::SHARE_HEIGHT)
            ->toJpeg(quality: 85, progressive: true);

        Storage::disk($this->disk())->put("{$base}-share.jpg", (string) $encoded);
    }

    public function shareUrl(string $base): string
    {
        return Storage::disk($this->disk())->url("{$base}-share.jpg");
    }

    public function delete(?string $base, array $widths = self::WIDTHS): void
    {
        if (! $base) {
            return;
        }

        Storage::disk($this->disk())->delete([
            ...array_map(fn (int $w) => "{$base}-{$w}.webp", $widths),
            "{$base}-share.jpg",
        ]);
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
