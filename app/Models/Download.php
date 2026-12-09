<?php

namespace App\Models;

use App\Enums\DownloadType;
use Database\Factories\DownloadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Arquivo da área de downloads. Fica fora de `public` e é entregue por rota (com contador).
 *
 * @property DownloadType $type
 * @property bool $active
 */
class Download extends Model
{
    /** @use HasFactory<DownloadFactory> */
    use HasFactory;

    protected $fillable = ['title', 'description', 'type', 'position', 'active'];

    protected $attributes = [
        'active' => true,
        'position' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => DownloadType::class,
            'active' => 'boolean',
            'position' => 'integer',
            'size' => 'integer',
            'downloads_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Download $download) => $download->deleteFile());
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_files');
    }

    /** @param Builder<Download> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /** @param Builder<Download> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('title');
    }

    public static function disk(): string
    {
        return config('site.downloads_disk', 'local');
    }

    public function hasFile(): bool
    {
        return $this->file_path !== null && Storage::disk(self::disk())->exists($this->file_path);
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(self::disk())->delete($this->file_path);
        }
    }

    /**
     * Dados para a página pública.
     *
     * @return array<string, mixed>
     */
    public function toView(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->label(),
            'url' => $this->file_path ? route('downloads.show', $this) : null,
            'size' => $this->size,
            'extension' => $this->original_name ? strtoupper(pathinfo($this->original_name, PATHINFO_EXTENSION)) : null,
        ];
    }
}
