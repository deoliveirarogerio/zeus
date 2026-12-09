<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

/**
 * Dados iniciais de contato (referência aprovada). Não sobrescreve o que já foi editado no painel.
 * Pendências com o cliente (seção 19): e-mail oficial, links das redes sociais e CNPJ.
 */
class SettingSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        if (Setting::query()->exists()) {
            return;
        }

        $settings->save([
            'company' => [
                'name' => 'Shadow Sistemas',
                'brand' => 'Zeus Comandos',
                'tagline' => 'Comandos, placas e assistência técnica para elevadores.',
                'document' => null,
            ],
            'contact' => [
                'email' => 'contato@shadowsistemas.com.br',
                'phones' => ['(11) 2143-8136', '(11) 2143-3257'],
                'whatsapp' => '5511994755415',
            ],
            'address' => [
                'street' => 'Rua Eugênio Gaudêncio Costa, 39',
                'district' => 'Vila União',
                'city' => 'São Paulo',
                'state' => 'SP',
                'zip' => '03920-040',
            ],
            'social' => [
                'facebook' => null,
                'instagram' => null,
                'linkedin' => null,
                'youtube' => null,
            ],
        ]);
    }
}
