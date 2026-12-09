<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Conteúdo editável da página inicial (Etapa 6), gravado na tabela `settings`, chave `home`.
 *
 * Fica fora do SettingService de propósito: as configurações gerais vão para todas as
 * páginas (props compartilhadas do Inertia) e o conteúdo da home só interessa à home.
 * Imagens vazias usam as fotos padrão do site (resources/js/lib/media.ts).
 */
class HomeContentService
{
    public const KEY = 'home';

    public const CACHE_KEY = 'site.home';

    /** Ícones disponíveis para os diferenciais (ver SiteIcon.vue). */
    public const ICONS = [
        'users' => 'Pessoas',
        'shield' => 'Escudo (garantia)',
        'headset' => 'Fone (suporte)',
        'truck' => 'Caminhão (entrega)',
        'cpu' => 'Placa eletrônica',
        'drafting' => 'Compasso (projetos)',
    ];

    /**
     * Imagens da home: campo => [diretório, larguras geradas em WebP].
     *
     * @var array<string, array{0: string, 1: list<int>}>
     */
    public const IMAGES = [
        'about.image' => ['home', [800, 1200, 1536]],
        'banner.background' => ['home', [1280, 1920]],
        'banner.thumb1' => ['home', [320]],
        'banner.thumb2' => ['home', [320]],
    ];

    /**
     * Valores iniciais (textos do site anterior, ver SiteContentService).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'seo' => [
                'title' => 'Comandos, indicadores e conserto de placas para elevadores',
                'description' => 'Comando eletrônico Zeus VVVF, indicadores de posição e conserto de placas eletrônicas para elevadores. Desde 1995. Solicite seu orçamento.',
            ],
            'features' => [
                'enabled' => true,
                'eyebrow' => 'Desde 1995 em eletrônica para elevadores',
                'title' => 'Por que nos escolher',
                'items' => [
                    ['icon' => 'users', 'title' => 'Técnicos especializados', 'text' => 'Equipe com muitos anos de experiência em manutenção e recondicionamento de placas e módulos.'],
                    ['icon' => 'shield', 'title' => 'Garantia de qualidade', 'text' => 'Produtos e serviços com garantia contra defeitos e mais de 20 anos de experiência em automação.'],
                    ['icon' => 'headset', 'title' => 'Suporte técnico', 'text' => 'Suporte por rádio ou telefone sobre a operação dos comandos, com quem conhece o equipamento.'],
                    ['icon' => 'truck', 'title' => 'Rápido atendimento', 'text' => 'Valores, prazos e remessas para todo o país informados na hora pelos nossos atendentes.'],
                ],
            ],
            'about' => [
                'enabled' => true,
                'title' => 'Zeus Comandos',
                'paragraphs' => [
                    'Desde 1995 no mercado de recondicionamento de placas e módulos eletrônicos para controle de elevadores.',
                    'Nossa equipe é especializada em conserto de placas e suporte técnico e já consertou mais de 17 mil equipamentos, com rapidez e qualidade. Atendemos conservadoras de elevadores, condomínios, administradoras, seguradoras e consultores técnicos em todo o Brasil e na América Latina.',
                ],
                'founded_year' => SiteContentService::FOUNDED_YEAR,
                'counter_value' => '17 mil+',
                'counter_label' => 'EQUIPAMENTOS CONSERTADOS',
                'button_label' => 'Ver mais',
                'button_url' => '/a-empresa',
                'image' => null,
                'image_alt' => null,
            ],
            'cta' => [
                'enabled' => true,
                'text' => 'Procurando o produto certo?',
                'button_label' => 'Solicitar orçamento',
                'button_url' => '/orcamento',
            ],
            'products' => [
                'enabled' => true,
                'eyebrow' => 'Linha Zeus',
                'title' => 'Nossos produtos',
                'limit' => 8,
            ],
            'banner' => [
                'enabled' => true,
                'eyebrow' => 'ZEUS VVVF',
                'title' => 'Modernização de comandos para elevadores',
                'text' => 'Lançado na EXPO ELEVADOR 2014, o Zeus VVVF leva controle de velocidade, diagnóstico de falhas e configuração remota a elevadores novos e antigos.',
                'button_label' => 'Conheça o Zeus VVVF',
                'button_url' => '/produtos/quadros-de-comando/zeus-vvvf',
                'background' => null,
                'thumb1' => null,
                'thumb1_alt' => null,
                'thumb2' => null,
                'thumb2_alt' => null,
            ],
            'blog' => [
                'enabled' => true,
                'eyebrow' => 'Novidades do nosso blog',
                'title' => 'Blog',
                'limit' => 4,
            ],
        ];
    }

    /**
     * Conteúdo salvo mesclado com os padrões (seção a seção).
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $stored = (array) (Setting::query()->find(self::KEY)?->value ?? []);

            return collect(self::defaults())
                ->map(fn (array $defaults, string $section) => array_replace($defaults, Arr::only((array) ($stored[$section] ?? []), array_keys($defaults))))
                ->all();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    public function yearsOfExperience(): int
    {
        return (int) now()->year - (int) $this->get('about.founded_year', SiteContentService::FOUNDED_YEAR);
    }

    /**
     * Grava os textos e troca/remove as imagens.
     *
     * @param  array<string, array<string, mixed>>  $sections  dados validados (sem os campos de imagem)
     * @param  array<string, UploadedFile|null>  $uploads  campo de IMAGES => arquivo novo
     * @param  list<string>  $remove  campos de IMAGES a voltar para a foto padrão
     */
    public function save(array $sections, array $uploads = [], array $remove = [], ?int $userId = null): void
    {
        $current = $this->all();
        $images = app(ImageService::class);
        $data = [];

        foreach (self::defaults() as $section => $defaults) {
            $data[$section] = array_replace(
                Arr::only($current[$section], array_keys($defaults)),
                Arr::only((array) ($sections[$section] ?? []), array_keys($defaults)),
            );
        }

        foreach (self::IMAGES as $field => [$directory, $widths]) {
            $file = $uploads[$field] ?? null;
            $old = data_get($current, $field);

            if ($file || in_array($field, $remove, true)) {
                $images->delete($old, $widths);
                data_set($data, $field, null);
            }
            if ($file) {
                data_set($data, $field, $images->store($file, $directory, $widths));
            }
        }

        Setting::updateOrCreate(['key' => self::KEY], ['value' => $data, 'updated_by' => $userId]);
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Dados para a home do site: imagens como {src, srcset, alt} ou null (foto padrão).
     *
     * @return array<string, array<string, mixed>>
     */
    public function forSite(): array
    {
        $content = $this->all();

        $content['about']['years'] = $this->yearsOfExperience();
        $content['about']['image'] = $this->image('about.image', $content['about']['image_alt'] ?? null);
        $content['banner']['background'] = $this->image('banner.background', '');
        // Sempre duas posições; null = foto padrão daquela posição.
        $content['banner']['thumbs'] = [
            $this->image('banner.thumb1', $content['banner']['thumb1_alt'] ?? null),
            $this->image('banner.thumb2', $content['banner']['thumb2_alt'] ?? null),
        ];

        unset($content['about']['image_alt'], $content['about']['founded_year']);
        foreach (['thumb1', 'thumb1_alt', 'thumb2', 'thumb2_alt'] as $key) {
            unset($content['banner'][$key]);
        }

        return $content;
    }

    /**
     * URLs para o painel mostrar a imagem atual de cada campo (null = foto padrão).
     *
     * @return array<string, string|null>
     */
    public function imageUrls(): array
    {
        return collect(self::IMAGES)
            ->mapWithKeys(fn (array $config, string $field) => [$field => $this->image($field, '')['src'] ?? null])
            ->all();
    }

    /**
     * @return array{src: string, srcset: string, alt: string}|null
     */
    private function image(string $field, ?string $alt): ?array
    {
        $base = $this->get($field);
        if (! $base) {
            return null;
        }

        $images = app(ImageService::class);
        $widths = self::IMAGES[$field][1];

        return [
            'src' => $images->url($base, $widths[count($widths) > 1 ? 1 : 0]),
            'srcset' => $images->srcset($base, $widths),
            'alt' => (string) $alt,
        ];
    }
}
