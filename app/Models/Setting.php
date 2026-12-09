<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuração do site em chave/valor (valor em JSON).
 * Use App\Services\SettingService para ler e gravar (com cache).
 *
 * @property string $key
 * @property array<string, mixed>|null $value
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'updated_by'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
