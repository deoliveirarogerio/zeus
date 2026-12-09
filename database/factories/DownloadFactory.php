<?php

namespace Database\Factories;

use App\Enums\DownloadType;
use App\Models\Download;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;

/**
 * @extends Factory<Download>
 */
class DownloadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->words(4, true)),
            'description' => fake()->sentence(),
            'type' => DownloadType::Manual,
            'active' => true,
            'position' => 0,
        ];
    }

    /**
     * Com arquivo gravado no disco de downloads.
     */
    public function withFile(string $name = 'manual.pdf', string $content = '%PDF-1.4 teste'): static
    {
        return $this->afterCreating(function (Download $download) use ($name, $content) {
            $path = "downloads/{$download->id}-".$name;
            Storage::disk(Download::disk())->put($path, $content);
            $download->forceFill(['file_path' => $path, 'original_name' => $name, 'size' => strlen($content)])->save();
        });
    }
}
