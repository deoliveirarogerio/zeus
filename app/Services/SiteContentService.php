<?php

namespace App\Services;

use Illuminate\Support\Arr;

/**
 * Conteúdo do site migrado de shadowsistemas.com.br (para onde zeuscomandos.com.br redireciona).
 *
 * Fonte única e provisória dos textos enquanto os módulos do painel não existem:
 * - slides           -> tabela `slides` (Etapa 3)
 * - categorias/produtos/downloads -> tabelas de produtos e downloads (Etapa 4)
 * - home, empresa, serviços -> `settings`/`pages` (Etapas 6 e 8)
 * Quando cada módulo for criado, estes dados viram o seeder da tabela correspondente
 * e as páginas passam a ler do banco, sem mudar os componentes Vue.
 *
 * Imagens: marcadores de https://placehold.co até o cliente enviar as fotos (seção 19).
 */
class SiteContentService
{
    /** Ano de início das atividades (site atual: "desde 1995"). */
    public const FOUNDED_YEAR = 1995;

    /**
     * Marcador de imagem. Em fundos com texto sobreposto (hero, banner), use $fg igual a $bg para não exibir legenda.
     */
    public static function placeholder(int $width, int $height, string $text, string $bg = '2A2C2F', string $fg = 'FFFFFF'): string
    {
        return sprintf('https://placehold.co/%dx%d/%s/%s/webp?text=%s', $width, $height, $bg, $fg, rawurlencode($text));
    }

    public function yearsOfExperience(): int
    {
        return (int) now()->year - self::FOUNDED_YEAR;
    }

    /**
     * Slides do hero (os banners do site atual eram só imagens; os textos abaixo descrevem o destino de cada um).
     *
     * @return list<array<string, string>>
     */
    public function slides(): array
    {
        return [
            [
                'eyebrow' => 'ZEUS VVVF',
                'title' => 'Comando eletrônico avançado para elevadores',
                'subtitle' => 'Controle de velocidade para novas instalações e modernização de elevadores com motores de corrente alternada.',
                'button_label' => 'Conheça o Zeus VVVF',
                'button_url' => '/produtos/quadros-de-comando/zeus-vvvf',
                'image' => self::placeholder(1920, 720, 'Slide Zeus VVVF', '0B2A3F', '0B2A3F'),
            ],
            [
                'eyebrow' => 'DESDE 1995',
                'title' => 'Conserto de placas eletrônicas para elevadores',
                'subtitle' => 'Mais de 17 mil equipamentos consertados, com análise e testes completos em bancada.',
                'button_label' => 'Conheça nossos serviços',
                'button_url' => '/servicos',
                'image' => self::placeholder(1920, 720, 'Slide Conserto de placas', '12394F', '12394F'),
            ],
            [
                'eyebrow' => 'INDICADORES',
                'title' => 'Indicadores de posição IPDS',
                'subtitle' => 'Modelos alfanuméricos e em matriz de pontos, com setas de direção e chamadas de pavimento.',
                'button_label' => 'Ver indicadores',
                'button_url' => '/produtos/indicadores',
                'image' => self::placeholder(1920, 720, 'Slide Indicadores', '0A5F93', '0A5F93'),
            ],
        ];
    }

    /**
     * Faixa "Por que nos escolher" (diferenciais da página de serviços do site atual).
     *
     * @return array{eyebrow: string, title: string, items: list<array<string, string>>}
     */
    public function features(): array
    {
        return [
            'eyebrow' => 'Desde 1995 em eletrônica para elevadores',
            'title' => 'Por que nos escolher',
            'items' => [
                ['icon' => 'users', 'title' => 'Técnicos especializados', 'text' => 'Equipe com muitos anos de experiência em manutenção e recondicionamento de placas e módulos.'],
                ['icon' => 'shield', 'title' => 'Garantia de qualidade', 'text' => 'Produtos e serviços com garantia contra defeitos e mais de 20 anos de experiência em automação.'],
                ['icon' => 'headset', 'title' => 'Suporte técnico', 'text' => 'Suporte por rádio ou telefone sobre a operação dos comandos, com quem conhece o equipamento.'],
                ['icon' => 'truck', 'title' => 'Rápido atendimento', 'text' => 'Valores, prazos e remessas para todo o país informados na hora pelos nossos atendentes.'],
            ],
        ];
    }

    /**
     * Seção "Sobre" da home e página A Empresa.
     *
     * @return array<string, mixed>
     */
    public function company(): array
    {
        return [
            'title' => 'Shadow Sistemas',
            'summary' => [
                'Desde 1995 no mercado de recondicionamento de placas e módulos eletrônicos para controle de elevadores.',
                'Nossa equipe é especializada em conserto de placas e suporte técnico e já consertou mais de 17 mil equipamentos, com rapidez e qualidade. Atendemos conservadoras de elevadores, condomínios, administradoras, seguradoras e consultores técnicos em todo o Brasil e na América Latina.',
            ],
            'counter' => ['value' => '17 mil+', 'label' => 'EQUIPAMENTOS CONSERTADOS'],
            'image' => self::placeholder(800, 600, 'Foto da empresa', '0B2A3F', 'E6F3FC'),
            'history' => [
                'Em 2014, a Shadow Sistemas lançou o quadro de comando Zeus VVVF na EXPO ELEVADOR, a maior feira do setor de elevadores e escadas rolantes da América Latina.',
                'Além do comando, desenvolvemos indicadores de posição, setas e anunciadores de voz, e oferecemos projetos especiais de hardware e software para automação e controle.',
            ],
            'mission' => 'Gerar e agregar valor para clientes, acionistas, colaboradores e para a sociedade, atuando no segmento de conserto de placas e módulos eletrônicos.',
            'vision' => 'Ser uma empresa global e referência no segmento.',
            'values' => [
                ['title' => 'Pessoas', 'text' => 'Comprometimento e realização das pessoas, tratadas com respeito e como parte do negócio.'],
                ['title' => 'Clientes', 'text' => 'Satisfação e fidelização dos nossos clientes.'],
                ['title' => 'Comunicação', 'text' => 'Comunicação clara e precisa, com responsabilidade e confiança entre as partes e foco em resultados.'],
                ['title' => 'Ética', 'text' => 'Padrões éticos de conduta, com responsabilidade econômica, social e ambiental.'],
            ],
            'audience' => ['Conservadoras de elevadores', 'Condomínios', 'Administradoras', 'Seguradoras', 'Consultores técnicos'],
        ];
    }

    /**
     * Serviços (página /servicos e /servicos/{slug}).
     *
     * @return list<array<string, string>>
     */
    public function services(): array
    {
        return [
            [
                'slug' => 'conserto-de-placas-eletronicas',
                'icon' => 'cpu',
                'title' => 'Conserto de placas eletrônicas',
                'summary' => 'Conserto de placas e módulos eletrônicos de elevadores, com cada manutenção feita por profissionais qualificados.',
                'body' => 'Temos toda a estrutura para análise e reparo de placas e módulos eletrônicos de elevadores. Cada manutenção recebe atenção individual e é feita por profissionais qualificados, com os testes necessários antes da devolução. Para agilizar o conserto, preencha o relatório de descrição de defeitos e envie junto com a placa ou o módulo.',
            ],
            [
                'slug' => 'suporte-tecnico',
                'icon' => 'headset',
                'title' => 'Suporte técnico',
                'summary' => 'Análise e reparo de equipamentos microprocessados e suporte por rádio ou telefone sobre a operação dos comandos.',
                'body' => 'Contamos com uma estrutura completa para análise e reparo de equipamentos microprocessados, com todos os instrumentos e testes necessários. Também oferecemos suporte por rádio ou telefone para tirar dúvidas sobre a operação dos comandos.',
            ],
            [
                'slug' => 'tecnicos-especializados',
                'icon' => 'users',
                'title' => 'Técnicos especializados',
                'summary' => 'Equipe com anos de experiência em manutenção e recondicionamento.',
                'body' => 'Nossa equipe tem muitos anos de experiência em manutenção e recondicionamento de placas e módulos eletrônicos, para evitar transtornos e prejuízos à conservadora e ao cliente final.',
            ],
            [
                'slug' => 'garantia-de-qualidade',
                'icon' => 'shield',
                'title' => 'Garantia de qualidade',
                'summary' => 'Produtos e serviços com garantia contra defeitos.',
                'body' => 'Todos os nossos produtos e serviços têm garantia contra defeitos. Nossa equipe soma mais de 20 anos de experiência em automação industrial.',
            ],
            [
                'slug' => 'projetos-especiais',
                'icon' => 'drafting',
                'title' => 'Projetos especiais',
                'summary' => 'Hardware e software para automação e controle, do projeto ao protótipo.',
                'body' => 'Desenvolvemos hardware e software para automação e controle, do projeto ao protótipo final, de acordo com a necessidade do cliente.',
            ],
            [
                'slug' => 'rapido-atendimento',
                'icon' => 'truck',
                'title' => 'Rápido atendimento',
                'summary' => 'Valores, prazos e remessas informados na hora, para todo o país.',
                'body' => 'As informações do material de cada cliente ficam disponíveis para os nossos atendentes, que informam valores, prazos e remessas para todo o país no momento do atendimento.',
            ],
        ];
    }

    /** @return array<string, string>|null */
    public function service(string $slug): ?array
    {
        return Arr::first($this->services(), fn (array $s) => $s['slug'] === $slug);
    }

    /**
     * Categorias com produtos (a categoria "Acessórios" do site atual não tinha itens e fica de fora).
     *
     * @return list<array<string, string>>
     */
    public function categories(): array
    {
        return [
            [
                'slug' => 'quadros-de-comando',
                'name' => 'Quadros de comando',
                'description' => 'Comando eletrônico Zeus VVVF e acessórios de programação.',
            ],
            [
                'slug' => 'indicadores',
                'name' => 'Indicadores',
                'description' => 'Indicadores de posição, setas e anunciadores de voz para cabine e pavimentos.',
            ],
        ];
    }

    /** @return array<string, string>|null */
    public function category(string $slug): ?array
    {
        return Arr::first($this->categories(), fn (array $c) => $c['slug'] === $slug);
    }

    /**
     * Produtos (sem preço: catálogo somente para orçamento).
     *
     * @return list<array<string, mixed>>
     */
    public function products(): array
    {
        $image = fn (string $name) => self::placeholder(600, 600, $name, 'E6F3FC', '0670B4');

        return [
            [
                'slug' => 'zeus-vvvf',
                'category' => 'quadros-de-comando',
                'name' => 'Quadro de Comando Zeus VVVF',
                'summary' => 'Comando eletrônico avançado para elevadores com controle de velocidade, para novas instalações ou modernização de elevadores com motores de corrente alternada.',
                'image' => $image('Zeus VVVF'),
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
                'featured' => true,
            ],
            [
                'slug' => 'programador',
                'category' => 'quadros-de-comando',
                'name' => 'Programador',
                'summary' => 'Programador remoto para monitoramento e programação das configurações do comando.',
                'image' => $image('Programador'),
                'attributes' => [
                    'Função' => 'Monitoramento e programação do comando',
                    'Compatibilidade' => 'Quadro de Comando Zeus VVVF',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'ipds-20a',
                'category' => 'indicadores',
                'name' => 'Indicador IPDS 20A',
                'summary' => 'Indicador de posição alfanumérico com dígitos de 20 mm, setas de direção e chamadas de subida e descida no pavimento.',
                'image' => $image('IPDS 20A'),
                'attributes' => [
                    'Tipo' => 'Alfanumérico',
                    'Altura dos dígitos' => '20 mm',
                    'Setas de direção' => 'Sim',
                    'Chamadas no pavimento' => 'Subida e descida',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'ipds-57a',
                'category' => 'indicadores',
                'name' => 'Indicador IPDS 57A',
                'summary' => 'Indicador de posição alfanumérico com dígitos de 57 mm e chamadas de subida e descida quando instalado no pavimento.',
                'image' => $image('IPDS 57A'),
                'attributes' => [
                    'Tipo' => 'Alfanumérico',
                    'Altura dos dígitos' => '57 mm',
                    'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'ipds-30mp',
                'category' => 'indicadores',
                'name' => 'Indicador IPDS 30MP',
                'summary' => 'Indicador de posição em matriz de pontos com dígitos de 30 mm e chamadas de subida e descida quando instalado no pavimento.',
                'image' => $image('IPDS 30MP'),
                'attributes' => [
                    'Tipo' => 'Matriz de pontos',
                    'Altura dos dígitos' => '30 mm',
                    'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'ipds-50mp',
                'category' => 'indicadores',
                'name' => 'Indicador IPDS 50MP',
                'summary' => 'Indicador de posição em matriz de pontos com dígitos de 50 mm e chamadas de subida e descida quando instalado no pavimento.',
                'image' => $image('IPDS 50MP'),
                'attributes' => [
                    'Tipo' => 'Matriz de pontos',
                    'Altura dos dígitos' => '50 mm',
                    'Chamadas no pavimento' => 'Subida e descida (quando instalado no pavimento)',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'seta-50mp',
                'category' => 'indicadores',
                'name' => 'Seta 50MP',
                'summary' => 'Seta sequencial em matriz de pontos com 50 mm, configurável por jumpers em 4 modelos de seta rotativa.',
                'image' => $image('SETA 50MP'),
                'attributes' => [
                    'Tipo' => 'Matriz de pontos, sequencial',
                    'Altura' => '50 mm',
                    'Modelos de seta rotativa' => '4, configuráveis por jumpers',
                ],
                'featured' => true,
            ],
            [
                'slug' => 'zeus-vox',
                'category' => 'indicadores',
                'name' => 'Zeus Vox',
                'summary' => 'Anunciador de andares com sistema eletrônico digitalizado de mensagens de voz.',
                'image' => $image('Zeus Vox'),
                'attributes' => [
                    'Função' => 'Anunciador de andares',
                    'Tecnologia' => 'Mensagens de voz digitalizadas',
                ],
                'featured' => true,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productsInCategory(string $categorySlug): array
    {
        return array_values(array_filter($this->products(), fn (array $p) => $p['category'] === $categorySlug));
    }

    /** @return array<string, mixed>|null */
    public function product(string $categorySlug, string $productSlug): ?array
    {
        return Arr::first($this->products(), fn (array $p) => $p['category'] === $categorySlug && $p['slug'] === $productSlug);
    }

    /**
     * Dados de um produto prontos para listagem (com URL e nome da categoria).
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    public function productCard(array $product): array
    {
        return [
            'slug' => $product['slug'],
            'name' => $product['name'],
            'summary' => $product['summary'],
            'image' => $product['image'],
            'url' => "/produtos/{$product['category']}/{$product['slug']}",
            'category' => $this->category($product['category'])['name'] ?? null,
        ];
    }

    /**
     * Categorias para o submenu Produtos e o rodapé.
     *
     * @return list<array{name: string, href: string}>
     */
    public function navCategories(): array
    {
        return array_map(fn (array $c) => ['name' => $c['name'], 'href' => "/produtos/{$c['slug']}"], $this->categories());
    }

    /**
     * Banner escuro da home.
     *
     * @return array<string, mixed>
     */
    public function darkBanner(): array
    {
        return [
            'eyebrow' => 'ZEUS VVVF',
            'title' => 'Modernização de comandos para elevadores',
            'text' => 'Lançado na EXPO ELEVADOR 2014, o Zeus VVVF leva controle de velocidade, diagnóstico de falhas e configuração remota a elevadores novos e antigos.',
            'button_label' => 'Conheça o Zeus VVVF',
            'button_url' => '/produtos/quadros-de-comando/zeus-vvvf',
            'image' => self::placeholder(1920, 800, 'Modernização', '1B1D21', '1B1D21'),
            'thumbs' => [
                self::placeholder(320, 192, 'Foto 1', '0B2A3F', 'E6F3FC'),
                self::placeholder(192, 192, 'Foto 2', '2A2C2F', 'E6F3FC'),
            ],
        ];
    }

    /**
     * Downloads. O arquivo do relatório ainda precisa ser enviado pelo cliente.
     *
     * @return list<array<string, mixed>>
     */
    public function downloads(): array
    {
        return [
            [
                'title' => 'Relatório de descrição de defeitos para assistência técnica',
                'description' => 'Preencha e envie junto com a placa ou o módulo para agilizar o conserto.',
                'type' => 'Formulário',
                'url' => null,
            ],
        ];
    }
}
