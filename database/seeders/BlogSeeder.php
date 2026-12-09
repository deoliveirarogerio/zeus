<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Blog: categorias iniciais (Notícias e Curiosidades, seção 10.4) e artigos de DEMONSTRAÇÃO
 * para mostrar o layout ao cliente. Textos originais; revisar ou excluir antes de publicar o site.
 * Capas em database/seeders/assets/blog (foto do cliente e fotos do Unsplash já usadas no site).
 * Só grava se ainda não houver categorias do blog.
 */
class BlogSeeder extends Seeder
{
    public function run(ImageService $images): void
    {
        if (BlogCategory::query()->exists()) {
            return;
        }

        $news = BlogCategory::create([
            'name' => 'Notícias',
            'description' => 'Novidades da Zeus Comandos: produtos, serviços e eventos do setor.',
            'position' => 1,
        ]);
        $trivia = BlogCategory::create([
            'name' => 'Curiosidades',
            'description' => 'Como funcionam os elevadores, os comandos e as placas eletrônicas.',
            'position' => 2,
        ]);

        $tags = collect(['VVVF', 'Modernização', 'Placas eletrônicas', 'Manutenção', 'Indicadores', 'Conserto'])
            ->mapWithKeys(fn (string $name) => [$name => BlogTag::create(['name' => $name])]);

        $author = User::query()->orderBy('id')->first();

        foreach ($this->posts($news, $trivia) as $index => $data) {
            $post = new BlogPost([
                'blog_category_id' => $data['category']->id,
                'title' => $data['title'],
                'excerpt' => $data['excerpt'],
                'content' => $data['content'],
                'cover_alt' => $data['cover_alt'],
                'status' => PostStatus::Published,
                'published_at' => now()->subDays($data['days_ago'])->setTime(9, 0),
            ]);
            $post->author_id = $author?->id;
            $post->cover_path = $images->store($this->asset($data['cover']), 'blog');
            $images->storeShare($this->asset($data['cover']), $post->cover_path);
            $post->save();

            $post->tags()->sync($tags->only($data['tags'])->pluck('id'));
        }
    }

    private function asset(string $file): UploadedFile
    {
        $path = database_path("seeders/assets/blog/{$file}");

        return new UploadedFile($path, $file, 'image/jpeg', null, true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function posts(BlogCategory $news, BlogCategory $trivia): array
    {
        return [
            [
                'category' => $news,
                'days_ago' => 2,
                'title' => 'Zeus VVVF: comando eletrônico para novas instalações e modernizações',
                'excerpt' => 'Conheça o quadro de comando da Zeus Comandos que controla a velocidade de elevadores com motores de corrente alternada.',
                'cover' => 'painel-fiacao.jpg',
                'cover_alt' => 'Interior de um quadro de comando elétrico com bornes e fiação organizada',
                'tags' => ['VVVF', 'Modernização'],
                'content' => <<<'HTML'
<p>O <strong>Zeus VVVF</strong> é o quadro de comando eletrônico desenvolvido pela Zeus Comandos para elevadores com motores de corrente alternada. Ele atende tanto novas instalações quanto a modernização de elevadores que já estão em funcionamento.</p>
<h2>O que o comando faz</h2>
<p>O comando é o "cérebro" do elevador: recebe as chamadas dos andares e da cabine, decide o sentido de viagem, controla a partida e a parada e monitora os dispositivos de segurança. No Zeus VVVF, o controle de velocidade é feito por inversor de frequência, o que deixa a viagem mais suave.</p>
<ul>
<li>Controle de velocidade com aceleração e desaceleração progressivas.</li>
<li>Diagnóstico de falhas para agilizar o atendimento técnico.</li>
<li>Configuração remota de parâmetros.</li>
</ul>
<h2>Lançado na EXPO ELEVADOR</h2>
<p>O Zeus VVVF foi apresentado em 2014 na EXPO ELEVADOR, a maior feira do setor de elevadores e escadas rolantes da América Latina. Desde então, a linha ganhou indicadores de posição, setas e anunciadores de voz que trabalham em conjunto com o comando.</p>
<h2>Como pedir um orçamento</h2>
<p>Cada elevador tem as suas particularidades: número de paradas, velocidade, tipo de motor e tensão. Para receber uma proposta, monte a sua lista na página de produtos e informe os dados do elevador no pedido de orçamento.</p>
HTML,
            ],
            [
                'category' => $news,
                'days_ago' => 9,
                'title' => 'Relatório de defeitos: como agilizar o conserto da sua placa',
                'excerpt' => 'Enviar a placa com a descrição do defeito ajuda a equipe técnica a encontrar a falha mais rápido.',
                'cover' => 'tecnico-bancada.jpg',
                'cover_alt' => 'Técnico da Zeus Comandos testando uma placa eletrônica na bancada',
                'tags' => ['Placas eletrônicas', 'Conserto'],
                'content' => <<<'HTML'
<p>Quando uma placa ou módulo eletrônico chega para conserto, cada detalhe sobre o defeito economiza tempo de bancada. Por isso a Zeus Comandos pede que a placa venha acompanhada do <strong>relatório de descrição de defeitos</strong>.</p>
<h2>O que informar no relatório</h2>
<ul>
<li>Modelo do comando e do elevador onde a placa estava instalada.</li>
<li>Como o defeito aparece: o elevador para, não atende chamadas, apresenta código de erro?</li>
<li>Se o defeito é constante ou intermitente, e em que situação acontece.</li>
<li>O que já foi verificado ou trocado antes do envio.</li>
</ul>
<h2>Por que isso faz diferença</h2>
<p>Defeitos intermitentes, por exemplo, nem sempre aparecem no primeiro teste. Saber em que condição a falha acontece permite reproduzi-la na bancada e confirmar o reparo antes da devolução.</p>
<h2>Onde encontrar o formulário</h2>
<p>O relatório fica na página de <a href="/downloads">Downloads</a>. Em caso de dúvida, fale com a nossa equipe pelo WhatsApp ou telefone.</p>
HTML,
            ],
            [
                'category' => $trivia,
                'days_ago' => 16,
                'title' => 'O que é VVVF e por que ele importa no elevador',
                'excerpt' => 'Entenda como a variação de tensão e frequência controla o motor e deixa a viagem mais suave e econômica.',
                'cover' => 'hall-elevadores.jpg',
                'cover_alt' => 'Hall de elevadores de um edifício com portas metálicas e iluminação indireta',
                'tags' => ['VVVF', 'Modernização'],
                'content' => <<<'HTML'
<p>VVVF é a sigla de <em>Variable Voltage, Variable Frequency</em>: tensão variável e frequência variável. É a técnica usada pelos inversores de frequência para controlar a velocidade de motores de corrente alternada, como os da maioria dos elevadores.</p>
<h2>Como funciona</h2>
<p>A velocidade de um motor de indução depende da frequência da energia que ele recebe. O inversor transforma a energia da rede e entrega ao motor uma frequência ajustável, junto com a tensão adequada. Assim o comando consegue acelerar e frear o elevador aos poucos, em vez de ligar e desligar o motor de uma vez.</p>
<h2>Vantagens na prática</h2>
<ul>
<li><strong>Conforto:</strong> partidas e paradas sem trancos.</li>
<li><strong>Nivelamento:</strong> a cabine para mais alinhada com o piso do andar.</li>
<li><strong>Menos desgaste:</strong> freio, cabos e componentes mecânicos sofrem menos.</li>
<li><strong>Consumo:</strong> o motor usa só a energia necessária para cada momento da viagem.</li>
</ul>
<h2>E nos elevadores antigos?</h2>
<p>Muitos elevadores antigos ainda usam comandos a relé, sem controle de velocidade. A modernização do comando com VVVF é um dos caminhos para trazer esses benefícios sem substituir o elevador inteiro. A avaliação deve ser feita por uma empresa de conservação habilitada.</p>
HTML,
            ],
            [
                'category' => $trivia,
                'days_ago' => 23,
                'title' => 'Como o elevador sabe em que andar está?',
                'excerpt' => 'Sensores na caixa de corrida e a lógica do comando trabalham juntos para mostrar o andar certo no indicador.',
                'cover' => 'indicador-pavimento.jpg',
                'cover_alt' => 'Porta de elevador com indicador de posição digital ao lado',
                'tags' => ['Indicadores'],
                'content' => <<<'HTML'
<p>O número que aparece no indicador de posição parece simples, mas depende de uma conversa constante entre sensores instalados na caixa de corrida e o comando do elevador.</p>
<h2>Sensores ao longo do percurso</h2>
<p>Na caixa de corrida existem pontos de referência, como ímãs ou cames, e na cabine ficam os sensores que os detectam. Cada vez que a cabine passa por um desses pontos, o comando recebe um sinal e atualiza a contagem dos andares. Em sistemas mais modernos, um encoder mede o movimento com precisão ainda maior.</p>
<h2>Referências de segurança</h2>
<p>Nos extremos do percurso ficam chaves que indicam o último e o primeiro andar. Elas servem para corrigir a contagem e também como proteção: se a cabine passar do limite, o comando interrompe o movimento.</p>
<h2>Do comando para o indicador</h2>
<p>Com a posição definida, o comando envia a informação para os indicadores da cabine e dos andares, que mostram o número do pavimento e as setas de sentido. Nos indicadores da linha IPDS, por exemplo, isso aparece em displays alfanuméricos ou de matriz de pontos.</p>
HTML,
            ],
            [
                'category' => $trivia,
                'days_ago' => 30,
                'title' => 'Quando modernizar o comando do elevador?',
                'excerpt' => 'Sinais de que o comando antigo já está custando mais do que deveria em paradas e manutenção.',
                'cover' => 'predios.jpg',
                'cover_alt' => 'Edifícios altos vistos de baixo contra o céu',
                'tags' => ['Modernização', 'Manutenção'],
                'content' => <<<'HTML'
<p>Um elevador pode funcionar por décadas, mas o comando costuma envelhecer antes da parte mecânica. Alguns sinais indicam que vale a pena avaliar a modernização.</p>
<h2>Sinais de alerta</h2>
<ul>
<li>Paradas frequentes, que voltam mesmo depois do conserto.</li>
<li>Peças de reposição difíceis de encontrar ou fora de linha.</li>
<li>Partidas e paradas com trancos, ou cabine parando desnivelada.</li>
<li>Tempo de espera alto nos horários de pico.</li>
<li>Comando a relé, sem diagnóstico de falhas.</li>
</ul>
<h2>O que muda com a modernização</h2>
<p>A troca do comando por um modelo eletrônico com controle de velocidade traz viagens mais suaves, diagnóstico mais rápido e menos desgaste dos componentes. Em muitos casos, a cabine, a máquina e as guias continuam as mesmas.</p>
<h2>Como começar</h2>
<p>O primeiro passo é uma avaliação técnica feita pela empresa de conservação responsável pelo elevador. Com os dados em mãos (paradas, velocidade, tipo de motor e tensão), fica fácil pedir um orçamento do comando adequado.</p>
HTML,
            ],
            [
                'category' => $trivia,
                'days_ago' => 37,
                'title' => 'Defeitos comuns em placas de elevador',
                'excerpt' => 'O que costuma falhar nas placas eletrônicas e quando o conserto é a melhor opção.',
                'cover' => 'placa-em-teste.jpg',
                'cover_alt' => 'Mãos com luvas testando uma placa eletrônica com as pontas de prova de um multímetro',
                'tags' => ['Placas eletrônicas', 'Conserto', 'Manutenção'],
                'content' => <<<'HTML'
<p>As placas eletrônicas do comando trabalham anos a fio, muitas vezes em casas de máquinas quentes e com variações na rede elétrica. Com o tempo, alguns defeitos aparecem com mais frequência.</p>
<h2>Os defeitos mais vistos na bancada</h2>
<ul>
<li><strong>Capacitores degradados:</strong> o calor resseca os capacitores eletrolíticos, que deixam de filtrar a alimentação.</li>
<li><strong>Fontes de alimentação:</strong> picos e quedas de tensão danificam reguladores e componentes de proteção.</li>
<li><strong>Relés e contatos:</strong> o desgaste mecânico causa mau contato e falhas intermitentes.</li>
<li><strong>Soldas trincadas:</strong> a dilatação causada pelo aquecimento abre trincas difíceis de ver a olho nu.</li>
<li><strong>Conectores oxidados:</strong> umidade e poeira prejudicam o contato entre placas e cabos.</li>
</ul>
<h2>Consertar ou trocar?</h2>
<p>Na maioria dos casos o conserto é mais rápido e econômico do que trocar o comando, principalmente quando a placa é de um modelo fora de linha. Na Zeus Comandos, cada placa passa por análise e testes em bancada antes de voltar ao cliente.</p>
<h2>Dica</h2>
<p>Antes de enviar a placa, preencha o relatório de descrição de defeitos. Ele ajuda a reproduzir a falha e encurta o prazo do conserto.</p>
HTML,
            ],
        ];
    }
}
