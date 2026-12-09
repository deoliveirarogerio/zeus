<?php

namespace Database\Seeders;

use App\Enums\DownloadType;
use App\Models\Download;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial migrado do site anterior da empresa (zeuscomandos.com.br).
 * Só grava se ainda não houver categorias (não sobrescreve o que foi editado no painel).
 * Sem imagens: o site mostra marcadores até as fotos serem enviadas pelo painel.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        if (ProductCategory::query()->exists()) {
            return;
        }

        foreach ($this->catalog() as $position => $data) {
            $category = ProductCategory::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'],
                'position' => $position + 1,
            ]);

            foreach ($data['products'] as $index => $item) {
                $product = $category->products()->create([
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'sku' => $item['sku'],
                    'summary' => $item['summary'],
                    'description' => $this->description($item),
                    'featured' => true,
                    'position' => $index + 1,
                ]);

                $product->specs()->createMany(collect($item['attributes'])
                    ->map(fn (string $value, string $name) => compact('name', 'value'))
                    ->values()
                    ->map(fn (array $row, int $i) => $row + ['position' => $i + 1])
                    ->all());
            }
        }

        Download::create([
            'title' => 'Relatório de descrição de defeitos para assistência técnica',
            'description' => 'Preencha e envie junto com a placa ou o módulo para agilizar o conserto.',
            'type' => DownloadType::Form,
            'position' => 1,
        ]);
    }

    /**
     * Descrição em HTML: funções e opcionais (o resumo já aparece no topo da página).
     *
     * @param  array<string, mixed>  $item
     */
    private function description(array $item): ?string
    {
        $html = '';
        $list = fn (array $items) => '<ul>'.implode('', array_map(fn (string $i) => '<li>'.e($i).'</li>', $items)).'</ul>';

        if (! empty($item['features'])) {
            $html .= '<h2>Funções</h2>'.$list($item['features']);
        }

        if (! empty($item['options'])) {
            $html .= '<h2>Opcionais</h2>'.$list($item['options']);
        }

        return $html !== '' ? $html : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            [
                'slug' => 'quadros-de-comando',
                'name' => 'Quadros de comando',
                'description' => 'Comando eletrônico Zeus VVVF e acessórios de programação.',
                'products' => [
                    [
                        'slug' => 'zeus-vvvf',
                        'sku' => 'ZEUS-VVVF',
                        'name' => 'Quadro de Comando Zeus VVVF',
                        'summary' => 'Comando eletrônico avançado para elevadores com controle de velocidade, para novas instalações ou modernização de elevadores com motores de corrente alternada.',
                        'attributes' => [
                            'Paradas' => 'Até 32, coletivo seletivo na subida e na descida',
                            'Controle de velocidade' => 'Inversor de frequência (vector drive)',
                            'Comunicação' => 'Interfaces seriais de chamada e de indicador de posição',
                            'Configuração' => 'Programador remoto com proteção por senha',
                            'Aplicação' => 'Novas instalações e modernização (motores de corrente alternada)',
                        ],
                        'features' => [
                            'Até 32 paradas, com coletivo seletivo na subida e na descida',
                            'Controle de velocidade por inversor de frequência (vector drive)',
                            'Interfaces seriais de chamada e de indicador de posição',
                            'Iluminação automática dos botões de chamada',
                            'Detecção de botões presos e cancelamento de chamadas falsas',
                            'Circuitos de segurança eletromecânicos e monitorados',
                            'Leitura do sensor de zona de porta',
                            'Operação de emergência em caso de incêndio',
                            'Reabertura da porta da cabine pelo botão do pavimento',
                            'Serviço de ascensorista e serviço independente',
                            'Alarme sonoro e visual de elevador preso',
                            'Estacionamento preferencial com porta da cabine aberta ou fechada',
                            'Memória de falhas com data, hora e status',
                            'Totalmente configurável pelo programador remoto, com proteção por senha',
                        ],
                        'options' => [
                            'Sistema duplex',
                            'Anunciador de voz',
                            'Gongo eletrônico de 2 tons em cada pavimento',
                            'Indicadores de posição em matriz de pontos com seta rotativa',
                        ],
                    ],
                    [
                        'slug' => 'programador',
                        'sku' => 'PROGRAMADOR',
                        'name' => 'Programador',
                        'summary' => 'Programador remoto para monitoramento e programação das configurações do comando.',
                        'attributes' => [
                            'Função' => 'Monitoramento e programação do comando',
                            'Compatibilidade' => 'Quadro de Comando Zeus VVVF',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'indicadores',
                'name' => 'Indicadores',
                'description' => 'Indicadores de posição, setas e anunciadores de voz para cabine e pavimentos.',
                'products' => [
                    [
                        'slug' => 'ipds-20a',
                        'sku' => 'IPDS 20A',
                        'name' => 'Indicador IPDS 20A',
                        'summary' => 'Indicador de posição alfanumérico com dígitos de 20 mm, setas de direção e chamadas de subida e descida no pavimento.',
                        'attributes' => [
                            'Tipo' => 'Alfanumérico',
                            'Altura dos dígitos' => '20 mm',
                            'Setas de direção' => 'Sim',
                            'Chamadas no pavimento' => 'Subida e descida',
                        ],
                    ],
                    [
                        'slug' => 'ipds-57a',
                        'sku' => 'IPDS 57A',
                        'name' => 'Indicador IPDS 57A',
                        'summary' => 'Indicador de posição alfanumérico com dígitos de 57 mm e chamadas de subida e descida quando instalado no pavimento.',
                        'attributes' => [
                            'Tipo' => 'Alfanumérico',
                            'Altura dos dígitos' => '57 mm',
                            'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                        ],
                    ],
                    [
                        'slug' => 'ipds-30mp',
                        'sku' => 'IPDS 30MP',
                        'name' => 'Indicador IPDS 30MP',
                        'summary' => 'Indicador de posição em matriz de pontos com dígitos de 30 mm e chamadas de subida e descida quando instalado no pavimento.',
                        'attributes' => [
                            'Tipo' => 'Matriz de pontos',
                            'Altura dos dígitos' => '30 mm',
                            'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                        ],
                    ],
                    [
                        'slug' => 'ipds-50mp',
                        'sku' => 'IPDS 50MP',
                        'name' => 'Indicador IPDS 50MP',
                        'summary' => 'Indicador de posição em matriz de pontos com dígitos de 50 mm e chamadas de subida e descida quando instalado no pavimento.',
                        'attributes' => [
                            'Tipo' => 'Matriz de pontos',
                            'Altura dos dígitos' => '50 mm',
                            'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                        ],
                    ],
                    [
                        'slug' => 'seta-50mp',
                        'sku' => 'SETA 50MP',
                        'name' => 'Seta 50MP',
                        'summary' => 'Seta sequencial em matriz de pontos com 50 mm, configurável por jumpers em 4 modelos de seta rotativa.',
                        'attributes' => [
                            'Tipo' => 'Matriz de pontos, sequencial',
                            'Altura' => '50 mm',
                            'Modelos de seta rotativa' => '4, configuráveis por jumpers',
                        ],
                    ],
                    [
                        'slug' => 'zeus-vox',
                        'sku' => 'ZEUS VOX',
                        'name' => 'Zeus Vox',
                        'summary' => 'Anunciador de andares com sistema eletrônico digitalizado de mensagens de voz.',
                        'attributes' => [
                            'Função' => 'Anunciador de andares',
                            'Tecnologia' => 'Mensagens de voz digitalizadas',
                        ],
                    ],
                ],
            ],
        ];
    }
}
