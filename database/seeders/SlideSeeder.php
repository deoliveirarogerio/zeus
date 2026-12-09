<?php

namespace Database\Seeders;

use App\Models\Slide;
use Illuminate\Database\Seeder;

/**
 * Slides iniciais (os banners do site atual eram só imagens; os textos descrevem o destino de cada um).
 * Sem imagem: o site mostra um marcador até o cliente enviar as fotos 1920×720 pelo painel.
 * Só grava se a tabela estiver vazia.
 */
class SlideSeeder extends Seeder
{
    public function run(): void
    {
        if (Slide::query()->exists()) {
            return;
        }

        $slides = [
            [
                'eyebrow' => 'ZEUS VVVF',
                'title' => 'Comando eletrônico avançado para elevadores',
                'subtitle' => 'Controle de velocidade para novas instalações e modernização de elevadores com motores de corrente alternada.',
                'button_label' => 'Conheça o Zeus VVVF',
                'button_url' => '/produtos/quadros-de-comando/zeus-vvvf',
            ],
            [
                'eyebrow' => 'DESDE 1995',
                'title' => 'Conserto de placas eletrônicas para elevadores',
                'subtitle' => 'Mais de 17 mil equipamentos consertados, com análise e testes completos em bancada.',
                'button_label' => 'Conheça nossos serviços',
                'button_url' => '/servicos',
            ],
            [
                'eyebrow' => 'INDICADORES',
                'title' => 'Indicadores de posição IPDS',
                'subtitle' => 'Modelos alfanuméricos e em matriz de pontos, com setas de direção e chamadas de pavimento.',
                'button_label' => 'Ver indicadores',
                'button_url' => '/produtos/indicadores',
            ],
        ];

        foreach ($slides as $index => $data) {
            Slide::create([...$data, 'position' => $index + 1, 'active' => true]);
        }
    }
}
