# Zeus Comandos — Instruções de Desenvolvimento

> **Para a IA da IDE:** leia este arquivo inteiro antes de qualquer tarefa e trate-o como a fonte da verdade do projeto. Em caso de dúvida entre este documento e uma suposição sua, siga o documento ou pergunte. Não instale pacotes fora da lista da seção 3 sem pedir aprovação.
> **Referência visual:** `docs/referencia-home-v2.html`. Ele define cores, fonte, espaçamentos e estrutura da home. Reproduza fielmente com componentes Vue.
> **Idioma:** interface, rotas, mensagens e comentários em **português do Brasil**. Código (variáveis, classes, tabelas) em inglês.

---

## 1. Objetivo e escopo

Site institucional + **catálogo de produtos somente para orçamento** (sem carrinho de compra, sem preço, sem gateway) + **blog completo** + **painel administrativo**, para a Zeus Comandos (comandos eletrônicos para elevadores).

**Dentro do escopo desta fase**
- Site público: Home, A Empresa, Serviços, Produtos (categorias + produto), Orçamento, Downloads, Blog (lista, categoria, artigo), Contato, páginas legais.
- Painel admin: slides, produtos, categorias, orçamentos, blog, downloads, páginas, configurações, usuários.
- SEO técnico, dados estruturados, SSR, LGPD, performance.

**Fora do escopo (backlog, ver seção 18):** newsletter própria, chatbot, módulo de ordens de serviço de conserto, multi-idioma, área de parceiros.

### Aviso sobre a referência visual
O cliente aprovou o **estilo** de um site de terceiros (layout, cor, tipografia). Reproduza só o estilo. **Não copie** imagens, logotipos, textos ou nomes de marcas desse site, nem marcas de terceiros (Otis, Kone, Monarch etc.) em conteúdo do site. Todo conteúdo é da Zeus Comandos.

---

## 2. Stack

| Camada | Escolha |
|---|---|
| Backend | PHP 8.3+, **Laravel 12** |
| Frontend | **Vue 3** (`<script setup>`, Composition API), **Inertia.js 2** |
| Estilo | **Tailwind CSS** (versão do starter kit do Laravel 12; ver tokens na seção 4) |
| Build | Vite |
| Banco | MySQL 8 / MariaDB 10.6+ |
| Filas/cache | Redis (ou driver `database` em hospedagem simples) |
| SSR | **Inertia SSR** (Node) nas páginas públicas, por causa de SEO/GEO |
| Testes | Pest (backend), Vitest (componentes críticos, opcional) |
| Qualidade | Laravel Pint, ESLint + Prettier, (opcional) Larastan |

Ponto de partida recomendado: `laravel new zeus --using=laravel/vue-starter-kit` (Vue + Inertia + Tailwind) e remover o que não for usado. Se a hospedagem não rodar Node para SSR, usar o fallback: páginas públicas em **Blade** com ilhas Vue, mantendo o admin em Inertia. Decidir isso na Etapa 0.

---

## 3. Pacotes autorizados

**Composer:** `inertiajs/inertia-laravel`, `tightenco/ziggy`, `intervention/image` (v3, driver GD/Imagick), `spatie/laravel-sluggable`, `spatie/laravel-sitemap`, `mews/purifier` (sanitizar HTML do editor), `spatie/laravel-permission` (se houver mais de um perfil), `pestphp/pest`, `laravel/pint`.
**NPM:** `vue`, `@inertiajs/vue3`, `pinia`, `@vueuse/core`, `@tiptap/vue-3` + extensões (`starter-kit`, `image`, `link`, `placeholder`), `lucide-vue-next` (ícones do admin), `vee-validate` + `zod` (opcional).
**Ícones do site público:** Material Symbols (peso 300), como no HTML de referência, ou SVGs locais.
**Fonte:** Lato (400/700/900), **auto-hospedada** (LGPD e performance).

---

## 3.1 Variáveis de ambiente (.env)

```
APP_NAME="Zeus Comandos"
APP_URL=https://www.exemplo.com.br
DB_*=...
MAIL_*=...                      # SMTP transacional
QUOTE_NOTIFY_TO=comercial@...   # recebe novos orçamentos
WHATSAPP_NUMBER=5511994755415   # só dígitos
TURNSTILE_SITE_KEY= / TURNSTILE_SECRET_KEY=   # anti-spam
FILESYSTEM_DISK=public          # ou s3/r2 em produção
```

---

## 4. Design system (tokens extraídos do HTML de referência)

| Token | Valor | Uso |
|---|---|---|
| `brand` | `#0889DC` | Topo, botões, links, selos, cards de data |
| `brand-dark` | `#0670B4` | Hover dos botões |
| `brand-soft` | `#E6F3FC` | Fundos suaves, hover |
| `ink` | `#222427` | Texto principal |
| `night` | `#2A2C2F` | Rodapé, banners escuros |
| `mute` | `#6B7280` | Texto secundário |
| Fonte | **Lato** 300/400/700/900 | Títulos 900/700, texto 400 |
| Sombra `card` | `0 8px 30px rgba(15,40,70,.10)` | Cards |
| Sombra `pill` | `0 6px 24px rgba(0,0,0,.18)` | Menu em pílula |
| Forma | **cantos retos** em botões e cards; **pílula** só no menu e nos botões de seta | |

Definir os tokens no tema do Tailwind (arquivo de configuração ou bloco `@theme`, conforme a versão instalada) e **nunca usar cores hexadecimais soltas nos componentes**.

Regras gerais: contraste mínimo WCAG AA, foco visível em todos os elementos interativos, tamanho mínimo de texto 12px (preferir 14px+ no corpo), layout mobile-first (360 / 768 / 1024 / 1280).

---

## 5. Componentes do site público (Vue)

Pasta `resources/js/components/site/`. Cada componente recebe dados por props (vindos do Inertia).

| Componente | Descrição | Dados |
|---|---|---|
| `TopBar` | Faixa azul fina: nome da empresa à esquerda, seletor de idioma (visual; só PT nesta fase) à direita | settings |
| `SiteHeader` | Logo, 3 blocos de contato (e-mail, telefone, WhatsApp com ícone em quadrado azul), redes sociais | settings |
| `PillNav` | Menu **em pílula branca sobre a base do topo do hero** (sobreposto, `-translate-y-1/2`), itens: Home, A Empresa, Produtos (com submenu de categorias), Serviços, Blog (blog), Downloads, Contato + ícone de busca. No celular vira menu retrátil | categorias |
| `HeroSlider` | Ver seção 6 | slides |
| `FeatureCards` | Faixa azul com eyebrow + título e 4 cards brancos **sobrepostos** à faixa (translate-y), ícone grande, título e texto curto | settings/pages |
| `AboutSection` | Imagem à esquerda com **selo azul** "N+ anos" no canto, texto à direita, contador "N+ PRODUTOS", botão | page `a-empresa` |
| `CtaBar` | Barra branca com sombra: "Procurando o produto certo?" + botão Solicitar orçamento | fixo |
| `ProductGrid` | Eyebrow + título centralizados, grade 4×2 (2 colunas no celular) com bordas finas, imagem do produto, nome, "ver mais" e "+ Adicionar ao orçamento" | produtos em destaque |
| `DarkBanner` | Seção escura com imagem de fundo, título em caixa-alta, texto, 2 miniaturas e botão | page/settings |
| `PostCard` | Imagem de capa, selo azul com data, título, resumo, "Detalhes" | posts |
| `SiteFooter` | Fundo `night`: marca + redes, navegação rápida, categorias, contato (telefones, WhatsApp, e-mail, endereço); barra inferior com copyright e botão "voltar ao topo" | settings |
| `FloatingContact` | Barra lateral fixa à direita: WhatsApp, E-mail, Orçamento (oculta no celular; no celular, botão flutuante de WhatsApp) | settings |
| `QuoteBadge` | Contador da lista de orçamento no cabeçalho | store Pinia |
| `ShareButtons` | Compartilhamento do blog (seção 10.4) | post |
| `CookieBanner` | Consentimento LGPD | — |

---

## 6. HeroSlider (requisito específico do cliente)

- **Largura 100% da viewport** (sem container limitando a imagem). O texto sobreposto fica dentro de container `max-w-7xl`.
- Altura: 460px (mobile), 540px (tablet), 620px (desktop). Imagens **1920×720 WebP**, tamanhos responsivos via `srcset`; **primeiro slide com `fetchpriority="high"`**, demais com `loading="lazy"`.
- **Zoom suave a cada troca de imagem** (efeito Ken Burns): o slide ativo faz `scale(1)` → `scale(1.08)` em ~8s, `ease-out`. O slide que sai mantém `scale(1.08)` enquanto some, para não haver "pulo".
- Transição entre slides: **fade de 1s**; autoplay a cada **6,5s**, pausa ao passar o mouse, retoma ao sair.
- Controles: setas circulares laterais, indicadores (traços) centralizados embaixo, navegação por teclado.
- Acessibilidade: `aria-roledescription="carrossel"`, `aria-live` desligado no autoplay, `aria-label` nos botões. Respeitar `prefers-reduced-motion` (sem zoom e sem autoplay).
- Cada slide vem do painel: imagem, **título, subtítulo, texto do botão, link, ordem, ativo, período de exibição (opcional)**. Texto é HTML real (não texto dentro da imagem, por SEO e acessibilidade).
- Implementação de referência (CSS e JS) está no HTML de referência: portar para `HeroSlider.vue` com `ref`, `onMounted`, `onBeforeUnmount` (limpar timers).

---

## 7. Estrutura de pastas

```
app/
  Http/Controllers/Site/        HomeController, PageController, ProductController, QuoteController,
                                BlogController, DownloadController, ContactController, SitemapController
  Http/Controllers/Admin/       DashboardController, SlideController, ProductCategoryController, ProductController,
                                QuoteRequestController, PostCategoryController, PostController, DownloadController,
                                PageController, SettingController, UserController, MediaUploadController
  Http/Requests/                um FormRequest por ação de escrita
  Http/Middleware/              HandleInertiaRequests (props globais: settings, categorias, menu, flash)
  Models/  Policies/  Actions/  (ex.: CreateQuoteRequest, ProcessImageUpload)
  Mail/    Jobs/  Services/     (ImageService, SeoService, WhatsappLinkService)
resources/js/
  pages/Site/…  pages/Admin/…   layouts/SiteLayout.vue, AdminLayout.vue
  components/site/  components/admin/  components/ui/
  stores/quote.ts               (Pinia: lista de orçamento)
  composables/                  useSeo, useShare, useQuote
  ssr.ts  app.ts
database/migrations, seeders, factories
tests/Feature, tests/Unit
```

Regras: controllers finos; regra de negócio em `Actions`/`Services`; validação sempre em `FormRequest`; autorização em `Policy`; nada de lógica em rotas.

---

## 8. Modelagem de dados (migrations)

```
users                 id, name, email, password, role (admin|editor|commercial), active, last_login_at, 2fa (opcional)
slides                id, title, subtitle, button_label, button_url, image_path, image_mobile_path nullable, position, active, starts_at, ends_at
product_categories    id, parent_id nullable, name, slug, description, image_path, position, active, seo_title, seo_description
products              id, category_id, name, slug, sku nullable, summary, description (HTML sanitizado), featured bool, active,
                      position, seo_title, seo_description, views_count
product_images        id, product_id, path, alt, position, is_cover
product_attributes    id, product_id, name, value, position          (ficha técnica)
product_files         id, product_id, download_id                    (manuais vinculados)
quote_requests        id, protocol (ORC-AAAA-000001), name, company, document nullable, email, phone, city, state, message,
                      elevator_data json nullable, status (new|in_analysis|sent|negotiating|won|lost), assigned_to nullable,
                      source/utm json, consent_at, consent_ip, internal_notes, timestamps
quote_items           id, quote_request_id, product_id nullable, product_name_snapshot, sku_snapshot, quantity, notes
quote_attachments     id, quote_request_id, path, original_name, mime, size
blog_categories       id, name, slug, description, position, active, seo_title, seo_description
blog_posts            id, blog_category_id, author_id, title, slug, excerpt, content (HTML sanitizado), cover_path, cover_alt,
                      status (draft|scheduled|published), published_at, reading_time, views_count, seo_title, seo_description,
                      og_image_path nullable
blog_tags / blog_post_tag   id, name, slug  /  blog_post_id, blog_tag_id
downloads             id, title, description, file_path (disco privado ou público), type (manual|catalog|datasheet|software),
                      product_id nullable, downloads_count, active
pages                 id, key (about|services|privacy|terms|…), title, slug, content json/HTML, seo_*
settings              key, value (json)      # contatos, redes, endereço, textos da home, números do "sobre"
contact_messages      id, name, email, phone, subject, message, consent_at, consent_ip, handled_at
redirects             id, from_path, to_path, code (301)
```

**Separação por domínio (decisão do cliente):** o blog tem tabelas próprias com prefixo `blog_` (`blog_categories`, `blog_posts`, `blog_tags`, `blog_post_tag`), sem nada em comum com as categorias de produtos (`product_categories`). Assim dá para exportar só um dos lados, ex.: `mysqldump zeus blog_categories blog_posts blog_tags blog_post_tag > blog.sql` ou `mysqldump zeus product_categories products product_images product_attributes product_files downloads > catalogo.sql`.

Índices: `slug` únicos, `status+published_at` em blog_posts, `active+position` em slides/categorias, `status+created_at` em quote_requests. Usar **soft deletes** em products, blog_posts e quote_requests.

---

## 9. Rotas

### Públicas
```
GET  /                                   Home
GET  /a-empresa                          Institucional
GET  /servicos  /servicos/{slug}         Serviços (conteúdo editável via pages)
GET  /produtos                           Catálogo (busca ?q=, categoria ?categoria=, paginação)
GET  /produtos/{categoria}               Lista da categoria
GET  /produtos/{categoria}/{produto}     Página do produto
GET  /orcamento                          Formulário + lista de itens
POST /orcamento                          Cria orçamento (throttle + captcha + honeypot)
GET  /orcamento/enviado/{protocol}       Confirmação
GET  /blog                               Lista (paginação, busca ?q=)
GET  /blog/categoria/{slug}              Por categoria
GET  /blog/tag/{slug}                    Por tag
GET  /blog/{slug}                        Artigo
GET  /blog/feed.xml                      RSS
GET  /downloads   GET /downloads/{id}    Lista / download (contador)
GET  /contato     POST /contato          Contato
GET  /busca?q=                           Busca geral (produtos + blog)
GET  /politica-de-privacidade   /termos-de-uso
GET  /sitemap.xml   /robots.txt
```
### Admin (`/admin`, middleware `auth` + `verified` + Policy)
CRUD (`resource`) para: slides, product-categories, products, post-categories, posts, tags, downloads, pages, users; `quote-requests` (index, show, update status/notes, export CSV); `settings` (edit/update); `uploads` (POST imagem do editor); `dashboard`. Login em `/admin/login`, recuperação de senha, bloqueio por tentativas, **2FA opcional** para admin.

---

## 10. Funcionalidades

### 10.1 Painel administrativo
- **Dashboard:** orçamentos por status (últimos 30 dias), orçamentos novos, produtos mais cotados, artigos mais lidos, downloads mais baixados, atalhos.
- **Padrão de telas CRUD:** tabela com busca, filtros, ordenação, paginação, ações em lote (ativar/desativar/excluir), reordenação por arrastar (slides, categorias, imagens do produto), mensagens de sucesso/erro, confirmação de exclusão, estados de carregando/vazio.
- **Upload de imagens:** validar tipo real (jpg/png/webp), limite 5 MB; **converter para WebP**, gerar tamanhos (ex.: 400, 800, 1200, 1920) e guardar `alt`. Arquivos do usuário nunca vão para `public` sem renomear.
- **Editor rico (TipTap):** títulos, listas, tabelas simples, links, imagens (upload), citação. O HTML salvo passa por `Purifier` (lista branca de tags).
- **Perfis:** `admin` (tudo), `editor` (blog, páginas, downloads), `commercial` (orçamentos, produtos). Policies por recurso.
- **Auditoria simples:** quem criou/alterou produto, post e orçamento (campo `updated_by` ou tabela de log).

### 10.2 Catálogo e orçamento (loja somente para orçamento)
Regras de negócio:
1. **Sem preço, sem carrinho de compra, sem pagamento.** Não criar campos de preço visíveis.
2. Em cada produto há **dois botões**: **"Adicionar ao orçamento"** e **"Pedir no WhatsApp"** (link `https://wa.me/{WHATSAPP_NUMBER}?text=` com texto pré-preenchido: nome do produto, SKU e URL da página).
3. A **lista de orçamento** é uma store Pinia persistida em `localStorage` (id, nome, sku, quantidade, observação); `QuoteBadge` mostra o total. O servidor **nunca confia** nos dados do cliente: ao enviar, busca os produtos pelo `id` e grava o **snapshot** (nome e SKU).
4. Formulário `/orcamento`: itens (editar quantidade, remover), **dados do elevador (opcionais):** nº de paradas, velocidade, tipo de motor, tensão, marca do comando atual; observações; contato (nome, empresa, CNPJ/CPF, e-mail, telefone com máscara, cidade/UF); upload opcional de fotos/PDF (máx. 3 arquivos, 5 MB); **checkbox de consentimento LGPD**; captcha.
5. Ao enviar: validar, criar `quote_request` + `quote_items` (transação), gerar **protocolo** `ORC-AAAA-000001`, enviar **e-mail ao comercial** (`QUOTE_NOTIFY_TO`) e **confirmação ao cliente** (via fila), limpar a lista, redirecionar à página de confirmação com botão de WhatsApp (mensagem com o protocolo).
6. Admin: lista com filtros por status/período/responsável; tela de detalhe com itens, dados do elevador, anexos, **notas internas**, mudança de status (`new → in_analysis → sent → negotiating → won/lost`), responsável, exportação CSV.
7. Pedido sem itens também é aceito (contato geral de orçamento).

### 10.3 Produtos (admin e site)
- Categoria hierárquica (2 níveis), produto com galeria (a capa é a primeira imagem), **ficha técnica** (atributos chave/valor), descrição rica, manuais/downloads vinculados, produtos relacionados (mesma categoria), destaque na home, ativo/inativo, SEO por produto.
- Página do produto: galeria com zoom, ficha técnica em tabela, botões de ação (seção 10.2), downloads, relacionados, **JSON-LD `Product`** (sem `offers`).
- Listagem: busca por nome/SKU, filtro por categoria, paginação de 12.

### 10.4 Blog completo
- **Categorias iniciais (seeder):** **Notícias** e **Curiosidades**; outras podem ser criadas no painel. No menu do site o item se chama **"Blog"** (decisão do cliente em 09/12/2026; antes era "Conhecimento").
- **Categorias** (uma por artigo) e **tags** (várias), **imagem de capa** obrigatória (com `alt`) para publicar, **resumo**, conteúdo rico, autor, **tempo de leitura** (calculado), **status** rascunho/agendado/publicado (agendamento via `schedule:run`), imagem OG opcional (1200×630), SEO por artigo (título e descrição), slug editável, contador de leituras (com proteção contra bot simples).
- Lista `/blog`: cards com capa, data, categoria, título, resumo; filtro por categoria e tag, busca, paginação de 9; barra lateral ou faixa de categorias.
- Artigo: capa, título, data, categoria, autor, índice automático dos H2 (opcional), conteúdo, **compartilhamento**, artigos relacionados (mesma categoria/tags), CTA para orçamento, **JSON-LD `Article`** e `BreadcrumbList`.
- **Compartilhamento em redes sociais (`ShareButtons`):** Facebook, X, LinkedIn, **WhatsApp**, Telegram, e-mail e **copiar link**; no celular usar a **Web Share API** (`navigator.share`) quando disponível. Links com `rel="noopener noreferrer"`, abrindo em nova janela; URLs com UTM (`utm_source=<rede>&utm_medium=social`). A página precisa ter **Open Graph e Twitter Card** corretos (seção 11), senão o compartilhamento sai sem imagem.
- **RSS** em `/blog/feed.xml`.

### 10.5 Downloads
Lista filtrável por tipo e produto, contador de downloads, arquivos fora de `public` com rota de entrega (`Storage::download`) quando necessário. Cadastro leve antes do download é opcional (flag por arquivo), a definir com o cliente.

### 10.6 Contato e páginas
Formulário de contato com protocolo simples, consentimento LGPD, captcha e e-mail ao comercial. Mapa do Google carregado **sob demanda** (clique) para respeitar LGPD e performance. Páginas institucionais e legais editáveis no painel.

---

## 11. SEO, GEO e SSR

- **SSR ligado** nas páginas públicas. `<Head>` do Inertia com `title`, `meta description`, **canonical**, `robots`, **Open Graph** (`og:title`, `og:description`, `og:image` 1200×630, `og:type`, `og:url`) e **Twitter Card** (`summary_large_image`). Criar o composable `useSeo()` e o `SeoService` (padrões globais + sobrescrita por entidade).
- **Dados estruturados (JSON-LD):** `Organization` e `LocalBusiness` (home), `Product`, `Article`, `BreadcrumbList`, `FAQPage` (onde houver FAQ), `WebSite` com `SearchAction`.
- `sitemap.xml` dinâmico (páginas, categorias, produtos, artigos), `robots.txt`, **redirecionamentos 301** do site antigo (tabela `redirects` + middleware).
- URLs semânticas, breadcrumbs visíveis, `h1` único por página, imagens com `alt` e `width/height` (evita CLS).
- **GEO (respostas de IA):** páginas com respostas diretas e estruturadas (blocos "O que é", "Como funciona", "Perguntas frequentes"), dados da empresa consistentes (nome, endereço, telefone) em todo o site, autoria e **data de atualização** nos artigos, arquivo opcional `llms.txt` descrevendo a empresa e as páginas-chave.
- Meta: Lighthouse **≥ 90** (Performance, Acessibilidade, Boas práticas, SEO) na Home, Produto e Artigo; LCP < 2,5s, CLS < 0,1, INP < 200ms.

---

## 12. Segurança e LGPD

- HTTPS obrigatório (HSTS), CSRF, escape de saída, `Purifier` em todo HTML vindo do editor, Eloquent/bindings (sem SQL cru com entrada do usuário), headers de segurança (CSP, X-Frame-Options, Referrer-Policy).
- **Rate limiting:** login, `POST /orcamento`, `POST /contato`, busca, downloads. **Captcha (Turnstile)** + **honeypot** nos formulários públicos.
- Uploads: validar MIME real e extensão, limitar tamanho e quantidade, renomear, armazenar fora de execução. Nunca expor caminho interno.
- Senhas com hash (bcrypt/argon2), política de senha, bloqueio por tentativas, 2FA opcional no admin.
- **LGPD:** Política de Privacidade e Termos, banner de cookies com categorias (necessários / analytics / marketing), **scripts de analytics só após consentimento**, consentimento registrado (data, IP, texto aceito) nos formulários, rotina de retenção e exclusão de dados de orçamentos e contatos, canal para solicitação de titular.
- Backups: banco diário, arquivos semanal, retenção de 30 dias, teste de restauração mensal. Logs de erro centralizados (Sentry ou similar).

---

## 13. Performance

- Imagens: WebP/AVIF, `srcset`/`sizes`, `loading="lazy"` (exceto LCP), dimensões explícitas.
- Fontes auto-hospedadas com `font-display: swap`; ícones em SVG ou subset.
- Cache: `Cache::remember` na Home (slides, destaques, últimos posts) invalidado ao salvar no admin; `route:cache`, `config:cache`, `view:cache` no deploy; OPcache ativo.
- Code splitting por página (Inertia) e carregamento tardio de editor/gráficos só no admin. Evitar N+1 (`with()`), paginação em toda listagem.
- Filas para e-mail e processamento de imagem; supervisor para workers.

---

## 14. Testes (Pest) — mínimo obrigatório

- Orçamento: cria com itens, valida campos, rejeita honeypot/captcha, aplica rate limit, grava snapshot, envia e-mails (Mail fake), gera protocolo único.
- Blog: só mostra publicados, respeita agendamento, slug único, SEO/OG presentes, categoria e tag filtram.
- Produto: inativo não aparece, categoria filtra, busca funciona.
- Admin: acesso negado sem login e sem permissão, CRUD de cada módulo, upload converte para WebP.
- Sitemap contém só itens publicados; redirects 301 funcionam.
- Rodar `pint`, `pest` e `npm run build` antes de cada entrega.

---

## 15. Roteiro de implementação (ordem sugerida)

Cada etapa termina com testes passando e um commit. Peça à IA uma etapa por vez.

| # | Etapa | Critério de aceite |
|---|---|---|
| 0 | Setup: Laravel 12 + Vue + Inertia + Tailwind, tokens, fonte Lato local, SSR, Pint/ESLint, CI | `npm run build` e `php artisan test` passam; home em branco com layout |
| 1 | Autenticação do admin, perfis, `AdminLayout`, dashboard vazio | Login/logout, bloqueio por tentativas, policies |
| 2 | `settings` + `SiteLayout` (TopBar, SiteHeader, PillNav, SiteFooter, FloatingContact) | Idêntico ao HTML de referência em 360/768/1280px |
| 3 | Slides (admin) + `HeroSlider` | Zoom, fade, autoplay, 100% da largura, reduced-motion |
| 4 | Categorias e produtos (admin + site), galeria, ficha técnica, downloads | CRUD completo, páginas e JSON-LD |
| 5 | Lista de orçamento (Pinia), `POST /orcamento`, e-mails, painel de orçamentos | Fluxo ponta a ponta com protocolo e status |
| 6 | Home completa (FeatureCards, About, CtaBar, ProductGrid, DarkBanner, blog) | Dados vindos do admin |
| 7 | Blog completo (categorias, tags, capa, editor, agendamento, compartilhamento, RSS) | OG/Twitter válidos, share funcionando |
| 8 | Páginas institucionais, contato, busca, legais, cookies | LGPD e formulários ok |
| 9 | SEO final: sitemap, robots, redirects, schema, `llms.txt` | Lighthouse ≥ 90 |
| 10 | Segurança, performance, backups, deploy, documentação | Checklist da seção 16 |

---

## 16. Checklist de entrega

- [ ] Layout fiel ao HTML de referência em mobile, tablet e desktop
- [ ] Hero 100% da largura com zoom suave e transição, respeitando `prefers-reduced-motion`
- [ ] Orçamento funcionando sem preço/carrinho, com e-mails, protocolo e botão de WhatsApp por produto
- [ ] Blog com categorias, capa, compartilhamento e Open Graph validados
- [ ] Admin completo e permissões testadas
- [ ] SEO técnico, JSON-LD, sitemap, redirects, SSR
- [ ] LGPD (política, cookies, consentimentos), captcha e rate limit
- [ ] Lighthouse ≥ 90, testes verdes, build de produção
- [ ] Backups e monitoramento configurados, manual do admin entregue

---

## 17. Como pedir novas demandas à IA da IDE

Modelo de pedido:

```
Leia INSTRUCOES-DESENVOLVIMENTO-ZEUS.md.
Demanda: <o que quero>.
Contexto: <página/tela/módulo afetado>.
Regras: seguir a estrutura de pastas, tokens do design system e a lista de pacotes; sem novos pacotes sem avisar.
Entrega: migrations, controller, FormRequest, Policy, páginas Vue, testes Pest e atualização deste .md se a regra de negócio mudar.
```

Regras para a IA: mudanças pequenas e verificáveis; rodar testes e lint; não alterar regras de negócio sem avisar; **atualizar este documento** quando a decisão mudar; perguntar quando o pedido for ambíguo.

---

## 18. Backlog (próximas fases, já previstos na arquitetura)

1. **Newsletter própria:** inscrição com double opt-in, campanha automática a cada artigo publicado, descadastro com 1 clique, provedor de envio (SES/Brevo) com SPF/DKIM/DMARC, ou integração com a ferramenta que o cliente já usa. Migração da lista existente com limpeza, supressão e envio em ondas.
2. **Chatbot** com base de conhecimento e transferência para o WhatsApp, com mensagem fixa de segurança para urgências de elevador.
3. **Ordem de serviço de conserto de placas** com acompanhamento público do status.
4. **Seletor de comando** (wizard por dados do elevador).
5. **Área de parceiros** (conservadoras) e **multi-idioma** (o seletor de idioma do topo já existe visualmente).

---

## 19. Pendências com o cliente (conteúdo)

- Logo vetorial da Zeus Comandos, fotos reais de produtos, laboratório, equipe e eventos; imagens dos slides (1920×720).
- Texto institucional, anos de experiência, quantidade de produtos, e-mail oficial, links das redes sociais, CNPJ.
- Lista de categorias e produtos iniciais com ficha técnica; manuais para download.
- Quem recebe os orçamentos (e-mail e WhatsApp) e quem publica no blog.
- Contas de analytics, Search Console e Google Business Profile.

---

## 20. Registro de decisões técnicas

Decisões tomadas durante a implementação. Atualize esta seção quando algo mudar.

### Etapa 0 (setup)
- **Base:** `laravel/vue-starter-kit` **v1.0.2** (Laravel 12 + Inertia 2). O `dev-main` do starter kit já usa Laravel 13 / Inertia 3 e foi descartado por contrariar a seção 2. Framework atualizado para a última 12.x.
- **PHP local:** Laragon `php-8.3.19` (o PHP 8.2 padrão do Laragon não atende a seção 2; o 8.4 instalado está sem extensões no `php.ini`). `composer.json` exige `php ^8.3`.
- **Tailwind:** 3.4 (versão do starter kit v1.0.2). Tokens em `tailwind.config.js` (`brand`, `brand-dark`, `brand-soft`, `ink`, `night`, `mute`, sombras `card` e `pill`). Variáveis dos componentes de UI do painel em `resources/css/app.css`.
- **Fonte:** Lato 300/400/400 itálico/700/900 em `resources/fonts/lato` (woff2, subset latin), `font-display: swap`, 400 e 900 com `preload`.
- **SSR:** Inertia SSR ligado (`resources/js/ssr.ts`, `bootstrap/ssr/ssr.js`). **Requer Node no servidor de produção** (`php artisan inertia:start-ssr` sob supervisor). Se a hospedagem não tiver Node, aplicar o fallback da seção 2 (páginas públicas em Blade). **Confirmar a hospedagem com o cliente.**
- **Vue fixado em 3.5.43** (`overrides` no `package.json`): a partir do Vue 3.5.44 o renderizador de servidor converte `innerHTML` em texto e o SSR do `@inertiajs/vue3` 2.3.29 passa a gerar `[object Promise]` no corpo da página. Rever ao atualizar o Inertia.
- **Testes:** Pest 3, SQLite em memória (`phpunit.xml`), SSR desligado nos testes. Desenvolvimento e produção em MySQL (banco `zeus`, utf8mb4).
- **Idioma/fuso:** `APP_LOCALE=pt_BR`, `APP_TIMEZONE=America/Sao_Paulo`; traduções em `lang/pt_BR`.
- **Contraste (WCAG AA):** texto branco sobre `brand` (#0889DC) tem contraste ≈ 3,7:1, insuficiente para texto normal (mínimo 4,5:1); sobre `brand-dark` (#0670B4) ≈ 5,3:1. No painel a cor primária é `brand-dark`. No site, usar `brand` em fundos com texto grande/negrito (≥ 18,66px negrito) ou ícones, e `brand-dark` em botões e links de texto pequeno. Validar com o cliente se o tom dos botões pode escurecer.
- **Pacotes herdados do starter kit (fora da lista da seção 3), mantidos para a UI do painel:** `radix-vue`, `class-variance-authority`, `clsx`, `tailwind-merge`, `tailwindcss-animate`. **Pendente de aprovação**; removidos: `@headlessui/vue`, `lucide`, `@tailwindcss/forms`, `laravel/sail`.
- **Referência visual:** `docs/referencia-home-v2.html` (recebida antes da Etapa 2).

### Etapa 1 (autenticação e painel)
- **Rotas do painel** em `routes/admin.php`, prefixo `/admin`, **URIs em português** (`/admin/login`, `/admin/esqueci-a-senha`, `/admin/usuarios`, `/admin/minha-conta`) e **nomes de rota em inglês** (`admin.users.index`...). Os módulos seguintes seguem o mesmo padrão (ex.: `/admin/produtos` → `admin.products.*`).
- **Sem cadastro público.** Usuários são criados por um administrador (já com e-mail verificado). Administrador inicial via `php artisan db:seed` (`ADMIN_EMAIL` / `ADMIN_PASSWORD` no `.env`).
- **Perfis sem `spatie/laravel-permission`:** coluna `users.role` + enum `App\Enums\UserRole`; o mapa perfil → módulos fica em `UserRole::modules()` e cada módulo (`App\Enums\AdminModule`) vira um Gate `module:<nome>`. As Policies de cada recurso usam `User::canAccessModule()`. O menu do painel mostra só os módulos do perfil cuja rota já existe (`resources/js/components/admin/adminNav.ts`).
- **Segurança do login:** bloqueio após 5 tentativas por e-mail + IP, limite extra de 10 POSTs/min por IP, usuário desativado não entra e é desconectado na próxima requisição, `last_login_at` registrado. Política de senha: 8+ caracteres em desenvolvimento; em produção 10+ com maiúsculas, minúsculas, números e verificação de vazamento.
- **2FA:** não implementado nesta etapa (opcional na seção 9); fica para a Etapa 10.
- **Painel sem SSR** (middleware `DisableInertiaSsr`); o SSR atende só o site público.
- **Logo:** `resources/images/logo-zeus.png|webp` (recortada da arte enviada pelo cliente, 513×295, fundo transparente). Não coloque arquivos em `public/build`: a pasta é apagada a cada build.

### Etapa 2 (settings e layout do site)
- **`settings`:** um registro por grupo (`company`, `contact`, `address`, `social`) com JSON; leitura e gravação por `App\Services\SettingService` (cache até o próximo salvamento; campos desconhecidos são ignorados). Editável em `/admin/configuracoes` (só administrador). Compartilhado com todas as páginas como prop `site`. `SettingSeeder` grava os dados da referência só se a tabela estiver vazia. Ordem de instalação: `php artisan migrate` **antes** de `php artisan db:seed`.
- **WhatsApp:** número em `settings.contact.whatsapp` (padrão: `WHATSAPP_NUMBER` do `.env`). Links montados por `WhatsappLinkService` (PHP) e `whatsappHref()` (`resources/js/lib/format.ts`).
- **Ícones do site:** SVG do `lucide-vue-next`, traço 1,5 (equivalente ao peso 300), em vez da fonte Material Symbols do Google (sem requisição externa).
- **Logo:** imagem do cliente no cabeçalho; no rodapé escuro, versão em texto da referência (o "COMANDOS" preto da arte não aparece sobre o fundo `night`). Pendente: logo vetorial/versão negativa (seção 19).
- **Menu em pílula:** `z-40`, acima do cabeçalho (na referência o cabeçalho `z-30` cobre a metade de cima da pílula); o cabeçalho ganhou `lg:pb-9` porque a logo em imagem é mais alta que a logo em texto da referência.
- **Páginas internas:** `SiteLayout` com `title`/`breadcrumbs` exibe a faixa `PageBanner` (escura) sob a pílula; a home usa o slot `hero`.
- **Submenu Produtos:** prop global `navCategories`, lida do banco desde a Etapa 4 (com subcategorias).
- **Contraste:** o layout segue as cores da referência (`bg-brand` com texto branco pequeno na TopBar e nos botões `.btn`), o que **não atinge WCAG AA**. Para corrigir basta trocar `bg-brand` por `bg-brand-dark` em `.btn` (`resources/css/app.css`) e em `TopBar.vue`. **Aguardando decisão do cliente.**
- **Conferência visual:** capturas com Chrome headless em 360/768/1280 px (360 px via iframe, porque o headless não renderiza abaixo de ~500 px).

### Conteúdo migrado do site atual
- **Fonte:** site anterior da empresa (`zeuscomandos.com.br`); textos, produtos e contatos vieram de lá (empresa desde 1995, 17 mil+ equipamentos consertados, missão/visão/valores, 6 serviços, 8 produtos em 2 categorias, relatório de defeitos para assistência técnica). Os textos foram reorganizados para a web, mantendo as informações; **revisar com o cliente**.
- **Onde está:** categorias, produtos e downloads já estão no banco (`CatalogSeeder`, Etapa 4), assim como os slides (`SlideSeeder`, Etapa 3). Home, empresa e serviços continuam em `App\Services\SiteContentService` (provisório) até as Etapas 6 e 8.
- **Páginas públicas já no ar:** `/`, `/a-empresa`, `/servicos`, `/servicos/{slug}`, `/produtos` (busca `?q=`), `/produtos/{categoria}`, `/produtos/{categoria}/{produto}`, `/downloads`, `/contato` (só dados de contato; o formulário entra na Etapa 8).
- **HeroSlider** implementado conforme a seção 6; os slides são cadastrados no painel desde a Etapa 3.
- **Imagens:** marcadores de `placehold.co` (hero e banner sem legenda). Trocar pelas fotos do cliente.
- **Foto da empresa (enviada pelo cliente):** técnico testando placa na bancada. Convertida para WebP (800, 1200 e 1536 px, de 2,6 MB para 68 a 190 KB) em `resources/images/empresa/` e usada no bloco "A Empresa" da home e na página A Empresa via `resources/js/lib/media.ts` (proporção 3:2). O PNG original não vai para o repositório.
- **Fotos de demonstração da faixa "Zeus VVVF" (home), aprovadas para mostrar ao cliente:** Unsplash, licença Unsplash (uso comercial livre, sem crédito obrigatório). Trocar pelas fotos reais quando chegarem (`resources/images/demo/` e `darkBannerPhotos` em `resources/js/lib/media.ts`).
  - Fundo: prédios vistos de baixo, Sean Pollock — https://unsplash.com/photos/low-angle-photo-of-city-high-rise-buildings-during-daytime-PhYq704ffdA (recortada abaixo do logotipo de um banco que aparecia no topo).
  - Foto 1: painel de comando elétrico, Aleksandr Lyaptsev — https://unsplash.com/photos/electrical-control-panel-with-multiple-modules-and-intricate-wiring-lTAh5dGmN-8
  - Foto 2: hall de elevadores, Aalo Lens — https://unsplash.com/photos/modern-hotel-lobby-with-elevators-and-wood-accents-1PXsFfTbEcI
  - A sobreposição escura agora deixa a foto aparecer à esquerda (o texto fica à direita) a partir de `lg`; no celular a foto fica sob uma camada escura uniforme.
- **Contatos atualizados:** e-mail `placas.elevadores@gmail.com`; Facebook, YouTube e X (Twitter). A rede "X" foi adicionada às configurações.
- **Pendências de conteúdo (seção 19):** arquivo PDF do relatório de defeitos (Downloads mostra "Em breve"), produtos da categoria Acessórios (vazia no site atual, por isso omitida), CNPJ, razão social, horário, LinkedIn, fotos.
- **Mini-loja de orçamento:** implementada na Etapa 5 (ver abaixo).

### Etapa 4 (categorias, produtos e downloads)
- **Pacotes instalados (seção 3):** `intervention/image` 3 (driver GD), `spatie/laravel-sluggable`, `mews/purifier`, `@tiptap/vue-3` 3 + `@tiptap/starter-kit` + `@tiptap/extension-placeholder` (+ `@tiptap/pm` e `@tiptap/core`, exigidos pelo TipTap). O link já vem no `Starter Kit` do TipTap 3, por isso `@tiptap/extension-link` não foi instalado à parte.
- **URIs do painel:** `Route::resourceVerbs` troca `create`/`edit` por `novo`/`editar` (ex.: `/admin/produtos/novo`, `/admin/produtos/{id}/editar`). Rotas: `/admin/produtos` (`admin.products.*`), `/admin/produtos/lote`, `/admin/produtos/{id}/fotos`, `/admin/categorias-de-produtos` (`admin.product-categories.*`), `/admin/downloads` (`admin.downloads.*`).
- **Permissões:** Policies sobre `ModulePolicy` (módulo `products` para produtos e categorias; `downloads` para downloads). Comercial vê produtos; editor vê downloads.
- **Categorias em 2 níveis:** a mãe precisa ser principal; categoria com filhas não vira subcategoria. A página da categoria principal lista também os produtos das subcategorias. Categoria inativa (ou com mãe inativa) esconde os seus produtos. Não é possível excluir categoria com produtos (inclusive na lixeira) ou subcategorias.
- **Produtos:** soft delete; slug gerado pelo nome na criação e mantido nas edições (pode ser editado); `created_by`/`updated_by` gravados (auditoria simples, seção 10.1); contador de visualizações que ignora robôs. A **ficha técnica** é a relação `specs()` (tabela `product_attributes`), porque `attributes` colide com o Eloquent. Ordem do catálogo: ordem da categoria → ordem do produto → nome. Ações em lote: ativar, desativar, destacar, tirar do destaque, excluir.
- **Descrição rica:** editor TipTap (títulos, negrito, itálico, listas, citação, linha, links). O HTML passa pelo Purifier, perfil `editor` em `config/purifier.php` (lista branca; sem `script`, eventos ou `javascript:`). Tabelas e imagens no texto entram com o blog (Etapa 7). As funções e os opcionais do site anterior viraram a descrição em HTML.
- **Imagens (`App\Services\ImageService`):** JPG/PNG/WebP até 5 MB (tipo real conferido), convertidas para **WebP** em 400, 800 e 1200 px de largura (sem ampliar), nome gerado (UUID), disco `SITE_MEDIA_DISK` (padrão `public`; exige `php artisan storage:link`). No banco fica só a base do caminho. Galeria: até 20 fotos por produto, texto alternativo, reordenação por botões (subir/descer, acessível por teclado; arrastar fica para depois) e a primeira foto é a capa. Sem foto, o site mostra um marcador.
- **Página do produto:** galeria com zoom 2× seguindo o mouse (no toque, abre a foto inteira), ficha técnica, descrição, downloads vinculados, relacionados (mesma categoria), canonical, Open Graph e **JSON-LD `Product` sem `offers` + `BreadcrumbList`**. O JSON-LD vai como texto filho de `<component :is="'script'">` dentro do `<Head>` (com `v-html` o Inertia grava `innerHTML` como atributo).
- **Listagens do site:** 12 por página, busca por nome, código ou resumo (`?q=`), filtro `?categoria=`; páginas com busca ou a partir da 2ª levam `noindex, follow`.
- **Downloads:** arquivos PDF, Word, Excel ou ZIP até 20 MB, gravados com nome gerado no disco privado `SITE_DOWNLOADS_DISK` (padrão `local`) e entregues por `GET /downloads/{id}` (contador, limite de 30/min, nome original no download). Tipo novo **Formulário** (relatório de defeitos) além dos da seção 8. A ligação com produtos é a tabela `product_files` (muitos-para-muitos), editada no formulário do download; a coluna `downloads.product_id` da seção 8 não foi criada por ser redundante. Download sem arquivo aparece como "Em breve".
- **Cache:** o submenu de categorias fica em cache até alguma categoria ser salva ou excluída.

### Etapa 5 (mini-loja de orçamento)
- **Lista no navegador:** store Pinia `quote` (`resources/js/stores/quote.ts`) gravada no `localStorage` (`zeus.orcamento.v1`), sincronizada entre abas; até 50 produtos, quantidade de 1 a 9.999, observação por item. Carregada no `onMounted` do `SiteLayout` (nunca no SSR). Botão "Adicionar ao orçamento" nos cards e na página do produto (com quantidade); `QuoteBadge` no cabeçalho e "Orçamento" na barra lateral levam a `/orcamento`.
- **Rotas:** `GET /orcamento` (`quotes.create`), `POST /orcamento` (`quotes.store`, limitador `quote`: 5 por minuto e 20 por dia por IP), `GET /orcamento/enviado/{protocolo}` (`quotes.sent`, só abre para a sessão que enviou o pedido). Painel: `/admin/orcamentos` (`admin.quote-requests.*`: lista, detalhe, atualização, exclusão), `/admin/orcamentos/exportar` (CSV com `;` e BOM, abre no Excel) e `/admin/orcamentos/anexos/{id}`.
- **Tabelas:** `quote_requests` (protocolo, dados do cliente, `elevator_data` JSON, situação, responsável, origem UTM, consentimento com data, IP e texto aceito, notas internas, soft delete), `quote_items` (com **nome e código do produto copiados** no envio, para o pedido não mudar se o produto for editado ou excluído) e `quote_attachments`.
- **Protocolo:** `ORC-AAAA-000001`, sequência por ano calculada dentro da transação com `lockForUpdate`; em colisão do índice único a gravação é repetida (até 3 vezes).
- **Formulário:** dados do elevador (paradas, velocidade, motor, tensão, marca do comando atual) opcionais; CPF ou CNPJ opcional com validação dos dígitos (`App\Rules\CpfCnpj`); telefone e documento com máscara; UF em lista; até 3 anexos JPG/PNG/WebP/PDF de 5 MB, gravados no disco privado `local` (`quotes/{id}/`) e baixados só pelo painel. Itens repetidos são somados; produtos excluídos ou inexistentes são recusados.
- **Antispam:** campo isca `website` (se preenchido, o pedido é recusado) + limitador + **Cloudflare Turnstile opcional**: só é exigido quando `TURNSTILE_SITE_KEY` e `TURNSTILE_SECRET_KEY` estão no `.env`.
- **LGPD:** caixa de consentimento obrigatória; o texto aceito (`QuoteRequest::CONSENT_TEXT`), a data e o IP ficam gravados. O link para a política de privacidade entra com a página na Etapa 8; a rotina de retenção, na Etapa 10.
- **Origem:** middleware `CaptureMarketingSource` guarda na sessão o primeiro `utm_*`, o domínio de referência e a página de entrada (fora do painel) e grava no pedido.
- **E-mails (na fila):** aviso para a empresa (`QUOTE_NOTIFY_TO`; se vazio, o e-mail das configurações), com "Responder" apontando para o cliente e link para o painel; confirmação com o protocolo para o cliente. Em produção é preciso um worker da fila (`php artisan queue:work`, ver seção 13).
- **Painel:** situações Novo, Em análise, Proposta enviada, Em negociação, Ganho e Perdido; responsável escolhido entre usuários ativos com acesso a orçamentos; filtros por busca, situação, responsável e período. O painel inicial mostra os pedidos dos últimos 30 dias por situação, os 5 mais recentes, os produtos mais cotados (90 dias), totais de produtos e downloads mais baixados (cada bloco só para quem tem o módulo).
- **Botão "Solicitar orçamento"** do `CtaBar` e da página de produto agora levam a `/orcamento` (antes `/contato`).

### Etapa 3 (slides no painel)
- **Feita depois das Etapas 4 e 5**, como combinado com o cliente.
- **Tabela `slides`:** campos da seção 8 + `eyebrow` (chamada curta acima do título, que a referência já usava) + `updated_by`. `image_path` aceita nulo só para os slides iniciais do `SlideSeeder` (mostram um marcador); pelo painel a imagem é obrigatória.
- **Imagens:** JPG/PNG/WebP até 5 MB, **mínimo 1200 px de largura (ideal 1920×720)**, convertidas para WebP em 768, 1280 e 1920 px (`srcset`). Imagem opcional para celular (até 767 px de tela) em 480 e 768 px; sem ela, o celular mostra um recorte da principal. As imagens são apagadas junto com o slide.
- **Link do botão:** caminho do site (`/produtos`, navega pelo Inertia) ou endereço completo `http(s)://` (link comum); outros formatos (`javascript:`, `//…`) são recusados. Texto e link do botão andam juntos.
- **Período de exibição:** "a partir de" e "até" opcionais (horário de Brasília). O painel mostra a situação: No ar, Agendado, Encerrado ou Inativo.
- **Ordem:** botões subir/descer (acessíveis por teclado), como as fotos de produto; slide novo entra no fim. Arrastar fica para depois.
- **Cache:** slides da home em cache por 5 minutos (para respeitar o período) e limpos ao salvar, excluir ou reordenar.
- **Correção:** a seta "próximo" do HeroSlider ficava escondida sob a barra lateral de contato (fixa à direita a partir de `md`); agora fica em `right-24`.
- **CSS do carrossel em `app.css` (classes `hero-slide*`), sem `<style scoped>`:** com SSR, o id de escopo do Vue difere entre o HTML do servidor (build) e o CSS do Vite dev, e os slides apareciam sobrepostos e sem navegação. **Regra: não usar `<style scoped>` em componentes do site renderizados no SSR**; prefira Tailwind ou classes globais com prefixo. Depois de `npm run build`, reinicie o SSR (`php artisan inertia:stop-ssr` e `inertia:start-ssr`).
- **Registro inexistente no painel:** abrir, salvar ou excluir um registro que já foi excluído (ex.: lista antiga em outra aba ou restaurada pelo botão Voltar) não mostra mais a página 404: volta para a tela anterior do painel, recarregada, com o aviso "Este registro não existe mais" (`bootstrap/app.php`). No site, continua 404.

### Etapa 7, parte 1 (blog no site)
- **Antecipada a pedido do cliente** (para ver artigos no site antes da Etapa 6). A parte 2 é o painel: cadastro de artigos, categorias e tags, editor, upload de capa e imagem OG.
- **Tabelas `blog_*`** conforme a seção 8, + `reading_time`, `views_count`, `og_image_path` e `updated_by`. Soft delete em `blog_posts`; as imagens só são apagadas na exclusão definitiva.
- **Visibilidade:** o artigo aparece quando não é rascunho, `published_at` já passou e a categoria está ativa. "Agendado" vira visível sozinho na data (a consulta compara com a hora atual), sem depender de `schedule:run`.
- **Rotas:** `/blog` (busca `?q=`, 9 por página), `/blog/categoria/{slug}`, `/blog/tag/{slug}`, `/blog/{slug}`, `/blog/feed.xml` (RSS 2.0, 20 últimos). Busca, tags e páginas seguintes levam `noindex, follow`.
- **Artigo:** capa (WebP 400/800/1200), data, categoria, autor (ou o nome da empresa), tempo de leitura (200 palavras/min, calculado ao salvar), tags, compartilhamento (`ShareButtons`: WhatsApp, Facebook, X, LinkedIn, Telegram, e-mail, copiar link e Web Share API quando existe; links com UTM), "Leia também" (mesma categoria ou tags), CTA de orçamento, Open Graph, Twitter Card e JSON-LD `Article` + `BreadcrumbList`. Contador de leituras ignora robôs.
- **Home:** seção "Novidades do nosso blog" com os 4 últimos artigos (adiantada da Etapa 6).
- **Datas:** formatadas em pt-BR no fuso de São Paulo (`resources/js/lib/date.ts`), iguais no SSR e no navegador.
- **Artigos de DEMONSTRAÇÃO (`BlogSeeder`):** 6 textos originais (2 Notícias, 4 Curiosidades) para mostrar o layout; **revisar ou excluir antes de publicar o site**. Capas em `database/seeders/assets/blog/` (1200×675), feitas a partir da foto do técnico enviada pelo cliente e das fotos do Unsplash já aprovadas (prédios, hall de elevadores e painel elétrico; origem acima). O seeder só roda se não houver categorias do blog.

### Etapa 7, parte 2 (blog no painel)
- **Menu Blog** com abas Artigos, Categorias e Tags (módulo `blog`: administrador e editor; o comercial não vê).
- **Artigos:** lista com miniatura, situação (Rascunho, Agendado, Publicado; "Agendado" mostra se já está no ar), leituras, busca e filtros por categoria e situação. Formulário com título, resumo (500), conteúdo, situação, data, categoria, tags, capa, texto alternativo e SEO (slug, título e descrição com contador). Excluir manda para a lixeira (soft delete).
- **Regras de publicação:** rascunho salva sem capa; para Agendado ou Publicado são obrigatórios **capa e texto alternativo**; Agendado exige data futura; Publicado sem data usa o momento do salvamento. Autor = quem criou; "última alteração por" fica registrado.
- **Capa:** JPG/PNG/WebP até 5 MB, mínimo 800 px de largura, ideal **1200×675**, convertida para WebP 400/800/1200.
- **Compartilhamento (Open Graph):** ao salvar a capa é gerada também `{base}-share.jpg`, **JPEG 1200×630** recortado no centro, porque WhatsApp e LinkedIn nem sempre mostram WebP na prévia do link. A "imagem para redes sociais" opcional (mínimo 600 px, ideal 1200×630) substitui a capa só no compartilhamento. O artigo publica `og:image` com `width/height/type/alt`, `og:site_name`, `og:locale`, `article:section`, `article:tag` e Twitter Card `summary_large_image`. Em produção, `APP_URL` precisa ser o domínio com https para as redes acharem a imagem; depois de publicar, dá para forçar a releitura no Sharing Debugger do Facebook e no Post Inspector do LinkedIn. Se o servidor ficar atrás de proxy que termina o HTTPS (Cloudflare, balanceador), preencher `TRUSTED_PROXIES` (`config/trustedproxy.php`), senão os links saem `http://`. **No deploy, testar a prévia de um artigo no WhatsApp e no Sharing Debugger.** (Teste local com ngrok: `TRUSTED_PROXIES=127.0.0.1,::1`, `APP_URL` = endereço do ngrok e `/admin` bloqueado por traffic policy.)
- **Imagens no texto:** botão "Inserir imagem" no editor (pede o texto alternativo), também ativo na descrição de produtos. Upload em `POST /admin/uploads/imagem` (blog ou produtos, 60 por minuto), WebP 800/1200 em `editor/AAAA/MM`. Essas imagens não são apagadas com o artigo (podem estar em outro texto). **Tabelas no editor ficaram de fora**: `@tiptap/extension-table` não está na lista da seção 3.
- **Tags:** digitadas no artigo (Enter ou vírgula, sugestões das existentes, até 15), sem repetir maiúsculas/acentos diferentes (comparação pelo slug). A aba Tags permite renomear (sem duplicar) e excluir, o que só tira a tag dos artigos.
- **Categorias:** nome, descrição, ordem, ativa e SEO. Não exclui categoria com artigos, inclusive os da lixeira; para tirar do site, desative.

### Etapa 6 (home completa, editável no painel)
- **Menu "Página inicial"** (módulo `pages`: administrador e editor), em `/admin/pagina-inicial`. Uma tela com atalhos para cada bloco e botão Salvar fixo no rodapé. Os slides continuam no menu Slides.
- **Gravação:** tabela `settings`, chave `home` (JSON), lida por `HomeContentService` com cache limpo ao salvar. Fica fora do `SettingService` de propósito: as configurações gerais vão em todas as páginas (props compartilhadas) e a home só interessa à home. Os textos do site anterior viraram os valores padrão (`HomeContentService::defaults()`); `SiteContentService` perdeu `features()` e `darkBanner()`.
- **Blocos e campos** (cada um com "Mostrar na home"):
  - Buscadores: título (até 70) e descrição (até 160) da home, também usados no `og:title/description`.
  - Diferenciais: chamada, título e exatamente 4 cards (ícone de uma lista fixa, título, texto).
  - A empresa: título, até 3 parágrafos, **ano de fundação** (calcula o selo "N+ anos", também na página A Empresa), número de destaque e legenda, botão e foto (mín. 800 px, ideal 1536×1024) com texto alternativo.
  - Chamada: frase, texto e link do botão.
  - Produtos: chamada, título e quantidade (4 ou 8). Os produtos são os marcados como **Destaque** no cadastro, na ordem de lá.
  - Faixa escura: chamada, título, texto, botão, fundo (mín. 1280 px, decorativo, sem alt) e 2 miniaturas (mín. 320 px, com alt).
  - Blog: chamada, título e quantidade (4 ou 8).
- **Fotos:** WebP em vários tamanhos em `home/`. Sem foto própria, cada lugar usa a **foto padrão** (`resources/js/lib/media.ts`), e o painel mostra a etiqueta "Foto padrão"; "Voltar para a foto padrão" apaga a enviada. Foto nova exige texto alternativo (menos o fundo).
- **Links dos botões:** caminho do site (`/produtos`) ou `https://…`, como nos slides; externos abrem em nova aba (`SmartLink.vue`).
- **Dev:** com o Vite dev ligado, o console mostra "Hydration attribute mismatch" nas imagens importadas pelo Vite (logo e fotos padrão): o SSR usa o caminho do build e o navegador o do Vite dev. Não acontece em produção.

### Regras de front-end
- **Tamanhos de fonte em `rem`, base 16px:** texto corrido `text-base` (1rem); rótulos, menus e metadados no mínimo `text-sm` (0,875rem); títulos maiores conforme a referência. Não usar tamanhos fixos em px (`text-[13px]`). Exceção única: rótulos sob ícones da barra lateral de contato (`text-xs`).
- **Sem comentários HTML (`<!-- -->`) nos templates Vue:** com SSR eles desalinham a hidratação (um botão recebeu os atributos do vizinho). Use comentários no `<script>`. O `vite.config.ts` também remove comentários na compilação (`compilerOptions.comments: false`).
- **Setas do HeroSlider** só a partir de `md`; no celular a navegação é pelos indicadores (área de toque ampliada).
