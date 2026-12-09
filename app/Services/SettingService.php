<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Lê e grava as configurações editáveis do site (tabela `settings`).
 * Cada grupo (company, contact, address, social) é uma linha com JSON.
 * Os valores ficam em cache até o próximo salvamento no painel.
 */
class SettingService
{
    public const CACHE_KEY = 'site.settings';

    /**
     * Grupos e campos aceitos, com os valores padrão.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'company' => [
                'name' => config('site.company_name', 'Shadow Sistemas'),
                'brand' => 'Zeus Comandos',
                'tagline' => 'Comandos, placas e assistência técnica para elevadores.',
                'document' => null,
            ],
            'contact' => [
                'email' => null,
                'phones' => [],
                'whatsapp' => config('site.whatsapp_number') ?: null,
            ],
            'address' => [
                'street' => null,
                'district' => null,
                'city' => null,
                'state' => null,
                'zip' => null,
            ],
            'social' => [
                'facebook' => null,
                'instagram' => null,
                'linkedin' => null,
                'youtube' => null,
                'x' => null,
            ],
        ];
    }

    /**
     * Todas as configurações, mescladas com os padrões.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $stored = Setting::query()->pluck('value', 'key')->all();

            return collect(self::defaults())
                ->map(fn (array $defaults, string $group) => array_replace($defaults, Arr::only($stored[$group] ?? [], array_keys($defaults))))
                ->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    /**
     * Grava um ou mais grupos e limpa o cache.
     *
     * @param  array<string, array<string, mixed>>  $groups
     */
    public function save(array $groups, ?int $userId = null): void
    {
        foreach (Arr::only($groups, array_keys(self::defaults())) as $group => $values) {
            Setting::updateOrCreate(
                ['key' => $group],
                ['value' => Arr::only($values, array_keys(self::defaults()[$group])), 'updated_by' => $userId],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
