<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Mews\Purifier\Facades\Purifier;

/**
 * Grava um produto e a ficha técnica numa transação.
 * A descrição (HTML do editor) passa pelo Purifier; quem criou/alterou fica registrado.
 */
class SaveProduct
{
    /**
     * @param  array<string, mixed>  $data  Dados validados por ProductRequest.
     */
    public function handle(array $data, User $user, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $user, $product) {
            $product ??= new Product;
            $isNew = ! $product->exists;

            $product->fill([
                ...collect($data)->except('specs')->all(),
                'description' => $this->cleanHtml($data['description'] ?? null),
                'position' => $data['position'] ?? 0,
            ]);
            $product->forceFill(['updated_by' => $user->id] + ($isNew ? ['created_by' => $user->id] : []));
            $product->save();

            $product->specs()->delete();
            $product->specs()->createMany(collect($data['specs'] ?? [])
                ->values()
                ->map(fn (array $row, int $i) => [
                    'name' => trim($row['name']),
                    'value' => trim($row['value']),
                    'position' => $i + 1,
                ])
                ->all());

            return $product;
        });
    }

    private function cleanHtml(?string $html): ?string
    {
        if ($html === null || trim(strip_tags($html)) === '') {
            return null;
        }

        return Purifier::clean($html, 'editor');
    }
}
