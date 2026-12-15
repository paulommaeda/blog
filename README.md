# Paulo Maeda Blog — plugin + tema WordPress

Plugin para o blog [paulomaeda.com](https://paulomaeda.com) com um **tema moderno, responsivo e mobile first** embutido.

## O que vem incluído

**Tema "Paulo Maeda Blog"** (fica em `themes/paulomaeda-blog`, registrado pelo plugin)

| Página | Template | O que mostra |
|---|---|---|
| Início | `front-page.php` | Abre direto nos posts: post em destaque, posts recentes, categorias e chamada para contato |
| Blog | `home.php` | Todos os posts em grade, com paginação |
| Sobre | `page-sobre.php` | Foto (imagem destacada da página), texto, redes sociais e últimos posts |
| Contato | `page-contato.php` | Formulário de contato + canais (e-mail e redes) |
| Post | `single.php` | Barra de progresso de leitura, tempo de leitura, capa, compartilhamento, autor, anterior/próximo, posts relacionados e comentários |
| Arquivo | `archive.php` | Categorias, tags, autor e datas |
| Extras | `search.php`, `404.php`, `page.php`, `index.php` | Busca, página não encontrada e páginas genéricas |

Também: modo claro/escuro (segue o sistema e tem botão), menu mobile em tela cheia, sem jQuery e sem fontes externas (carrega rápido).

**Plugin**

- Na ativação, cria as páginas **Início**, **Blog**, **Sobre** e **Contato** (se ainda não existirem) e define Início como página inicial e Blog como página de posts.
- Formulário de contato `[pm_contato]` com nonce, honeypot anti-spam e limite de 1 envio por minuto por IP. Envia via `wp_mail`.
- **SEO técnico** (desliga sozinho se Yoast, Rank Math, SEOPress ou AIOSEO estiverem ativos):
  - meta description, canonical, Open Graph e Twitter Card completos;
  - dados estruturados em `@graph`: WebSite (com busca), Person, WebPage/CollectionPage/AboutPage/ContactPage, BreadcrumbList, BlogPosting e ItemList;
  - imagem de compartilhamento em JPEG 1200×630 gerada da imagem destacada (WebP/AVIF não aparecem no WhatsApp e LinkedIn);
  - `noindex` em busca, datas e anexos; arquivo de autor redireciona para a página Sobre;
  - sitemap com data de atualização e sem a lista de usuários;
  - texto alternativo automático em imagens sem `alt`;
  - trilha de navegação visível, data de atualização e autor com `rel="author"` nos posts.
- **Preparado para IAs (ChatGPT, Gemini, Claude, Perplexity)**:
  - `/llms.txt`: resumo do site no padrão llmstxt.org (substitui o do Hostinger Tools);
  - `/llms-full.txt`: texto integral dos posts recentes em Markdown;
  - versão Markdown de cada post: acrescente `.md` ao endereço (ex.: `/meu-post.md`);
  - `robots.txt` liberando os robôs de busca das IAs, com opção de bloquear os de treinamento;
  - IndexNow: avisa Bing e outros buscadores na hora em que um post é publicado.
- **Compatível com o Autoblog** (ou qualquer publicação automática):
  - Post sem imagem destacada → usa a primeira imagem da biblioteca de mídia encontrada no conteúdo como destacada.
  - Se a imagem do conteúdo for externa, ela é usada no card mesmo assim; se não houver imagem, o card mostra um gradiente com a inicial do título.
  - Post sem resumo → gera um automaticamente a partir do conteúdo (usado nos cards e no SEO).
  - Tempo de leitura calculado automaticamente.

## Instalação

1. No GitHub, clique em **Code → Download ZIP**.
2. No WordPress: **Plugins → Adicionar novo → Enviar plugin**, escolha o ZIP e ative.
3. Aparecerá um aviso **"Ativar tema"** no painel — clique nele (ou vá em **Aparência → Temas** e ative "Paulo Maeda Blog").

> O tema mora dentro do plugin: se o plugin for desativado, o WordPress volta para o tema padrão.

## Configuração

**SEO e IA** (Aparência → Personalizar → SEO e IA): descrição do site, frase da página inicial, seu nome, cargo e mini biografia, imagem padrão de compartilhamento, código do Bing e a opção de permitir treinamento de IAs.

Em **Aparência → Personalizar**:

- **Identidade do site**: logo, título, descrição e ícone.
- **Cores → Cor de destaque**: muda a cor principal do tema inteiro.
- **Redes sociais e contato**: e-mail que recebe o formulário, mostrar ou não esse e-mail, e links de GitHub, LinkedIn, Instagram, X e YouTube.

Outras dicas:

- **Foto na página Sobre**: defina a *imagem destacada* da página Sobre (proporção 4:5 fica melhor).
- **Menus**: em **Aparência → Menus** use as posições "Menu principal" e "Menu do rodapé". Sem menu criado, o tema mostra Início, Blog, Sobre e Contato automaticamente.
- **E-mail**: para o formulário de contato chegar com confiança, configure SMTP (ex.: plugin *WP Mail SMTP*).
- **Bio do autor**: preencha em **Usuários → Perfil → Informações biográficas**; ela aparece no fim de cada post.

### Usando com o Autoblog

- Peça ao Autoblog para definir a **imagem destacada** sempre que possível; o tema usa o tamanho `pm-card` (800×450) e `pm-hero` (1600×900).
- Categorize os posts: a categoria aparece no card, alimenta a seção "Explore por tema" da home e os "Leia também".
- Depois de instalar, se já existirem imagens antigas, use um plugin como *Regenerate Thumbnails* para criar os novos tamanhos.

## Estrutura

```
paulomaeda-blog.php      # arquivo principal do plugin
includes/
  setup.php              # ativação, criação de páginas, aviso para ativar o tema
  helpers.php            # tempo de leitura, resumo, imagem do post, ícones SVG
  autoblog.php           # ajustes para posts automáticos
  contact.php            # formulário [pm_contato]
  seo.php                # meta tags, Open Graph, JSON-LD, robots.txt, sitemap
  llms.php               # llms.txt, llms-full.txt, Markdown dos posts, IndexNow
themes/paulomaeda-blog/      # o tema
  style.css              # todo o CSS (mobile first)
  assets/js/main.js      # menu, modo escuro, progresso de leitura, copiar link
  ...templates
```

Requisitos: WordPress 6.0+ e PHP 7.4+.
