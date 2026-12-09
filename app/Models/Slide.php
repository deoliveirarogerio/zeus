<?php

namespace App\Models;

use App\Services\ImageService;
use App\Services\SiteContentService;
use Database\Factories\SlideFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Slide do HeroSlider da home (seção 6). Imagem principal em 1920×720 e,
 * opcionalmente, uma versão para celular. Exibido quando ativo e dentro do período.
 *
 * @property bool $active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 */
class Slide extends Model
{
    /** @use HasFactory<SlideFactory> */
    use HasFactory;

    public const CACHE_KEY = 'site.home_slides';

    /** Larguras geradas para a imagem principal e para a de celular. */
    public const WIDTHS = [768, 1280, 1920];

    public const MOBILE_WIDTHS = [480, 768];

    protected $fillable = [
        'eyebrow',
        'title',
        'subtitle',
        'button_label',
        'button_url',
        'position',
        'active',
        'starts_at',
        'ends_at',
    ];

    protected $attributes = [
        'active' => true,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'position' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flushHomeCache());
        static::deleted(fn () => self::flushHomeCache());

        static::deleted(function (Slide $slide) {
            $images = app(ImageService::class);
            $images->delete($slide->image_path, self::WIDTHS);
            $images->delete($slide->image_mobile_path, self::MOBILE_WIDTHS);
        });
    }

    /**
     * Slides da home. O cache dura 5 minutos (para respeitar o período de exibição)
     * e é limpo sempre que um slide é salvo, excluído ou reordenado.
     *
     * @return list<array<string, string|null>>
     */
    public static function forHome(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, fn () => self::query()->visible()->ordered()->get()
            ->map(fn (Slide $slide) => $slide->toView())
            ->all());
    }

    public static function flushHomeCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  Builder<Slide>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /**
     * Ativo e dentro do período de exibição (datas vazias = sem limite).
     *
     * @param  Builder<Slide>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $now = now();

        $query->where('active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * Situação mostrada no painel: active, scheduled, expired ou inactive.
     */
    public function status(): string
    {
        return match (true) {
            ! $this->active => 'inactive',
            $this->starts_at?->isFuture() ?? false => 'scheduled',
            $this->ends_at?->isPast() ?? false => 'expired',
            default => 'active',
        };
    }

    public function imageUrl(int $width = 1920): string
    {
        return $this->image_path
            ? app(ImageService::class)->url($this->image_path, $width)
            : SiteContentService::placeholder(1920, 720, $this->title, '0B2A3F', '0B2A3F');
    }

    public function mobileImageUrl(int $width = 768): ?string
    {
        return $this->image_mobile_path ? app(ImageService::class)->url($this->image_mobile_path, $width) : null;
    }

    /**
     * Dados para o HeroSlider.
     *
     * @return array<string, string|null>
     */
    public function toView(): array
    {
        $images = app(ImageService::class);

        return [
            'id' => (string) $this->id,
            'eyebrow' => $this->eyebrow,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'button_label' => $this->button_label,
            'button_url' => $this->button_url,
            'image' => $this->imageUrl(),
            'srcset' => $this->image_path ? $images->srcset($this->image_path, self::WIDTHS) : null,
            'image_mobile' => $this->image_mobile_path
                ? $images->srcset($this->image_mobile_path, self::MOBILE_WIDTHS)
                : null,
        ];
    }
}
