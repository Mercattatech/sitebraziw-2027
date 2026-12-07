# Site Braziw — versão estática (2027)

Site institucional da **Braziw** (braziw.com.br), convertido de WordPress + Elementor para **HTML/CSS/JS estático**.
O visual é idêntico ao do WordPress: as páginas são o HTML que o WordPress gerava, exportado página por página,
com os mesmos CSS, scripts, fontes e imagens. Não há mais banco de dados, PHP de WordPress nem painel.

## Estrutura

```
site/                  ← O SITE. É esta pasta que vai para a hospedagem.
  index.html           ← página inicial
  <pagina>/index.html  ← cada página mantém a mesma URL do WordPress (ex.: /fale-conosco/)
  categoria/…          ← listagens de notícias por categoria
  wp-content/          ← CSS, JS, fontes e imagens (mesmos caminhos do WordPress, para não quebrar links)
  wp-includes/         ← jQuery e scripts base usados pelas páginas
  api/formulario.php   ← recebe os formulários (newsletter e Fale Conosco) e envia por e-mail
  404.html, sitemap.xml, robots.txt, .htaccess
api/                   ← fonte do endpoint de formulário (copiado para site/api/ na geração)
scripts/
  servidor-local.mjs   ← servidor para ver o site no computador
  exportar-wordpress.mjs, gerar-estatico.mjs ← ferramentas usadas na migração (ver abaixo)
```

## Ver o site no computador

Requer apenas Node.js (18+):

```bash
node scripts/servidor-local.mjs
# abra http://localhost:8080
```

No servidor local o formulário é simulado (responde sucesso sem enviar e-mail).

## Como editar o conteúdo

As páginas são HTML gerado pelo Elementor: cada bloco tem classes como `elementor-element-xxxxxxx`.

- **Texto**: abra `site/<pagina>/index.html`, procure o texto e altere direto no HTML.
- **Imagem**: coloque o arquivo em `site/wp-content/uploads/AAAA/MM/` e troque o `src` (e o `srcset`, se houver)
  no HTML. Imagens de fundo ficam no CSS da página: `site/wp-content/uploads/elementor/css/post-<ID>.css`.
- **Estilo de uma página**: `site/wp-content/uploads/elementor/css/post-<ID>.css` (o ID está em
  `data-elementor-id` no HTML).
- **Cabeçalho, menu e rodapé** se repetem em todas as páginas (`elementor-location-header` /
  `elementor-location-footer`). Para mudar o menu, altere em todos os `index.html` (busca e substituição no editor).
- **Página nova**: copie a pasta de uma página parecida, renomeie e edite. Inclua a URL em `site/sitemap.xml`.

## Formulários

Os formulários do Elementor continuam com o mesmo visual e comportamento (validação, mensagem de sucesso).
Antes eles enviavam para o `/wp-admin/admin-ajax.php` do WordPress; agora enviam para `site/api/formulario.php`,
que manda um e-mail.

**Configuração no servidor (obrigatória):** copie `site/api/config.exemplo.php` para `site/api/config.php`
e preencha o e-mail que recebe os contatos. O `config.php` não é versionado.

Requer hospedagem com PHP e a função `mail()` habilitada (padrão em hospedagens compartilhadas como Hostinger,
Locaweb, HostGator).

## Publicação

Envie **o conteúdo da pasta `site/`** (incluindo o `.htaccess`, que é um arquivo oculto) para a raiz do domínio
(`public_html/`). As URLs são as mesmas do WordPress, então links antigos, Google e redes sociais continuam funcionando.

O `.htaccess` já cuida de: HTTPS, barra final nas URLs, página 404, redirecionamento dos sitemaps antigos do
Rank Math e cache de arquivos estáticos.

**Atenção:** as pastas de outros sites que ficam no mesmo servidor (`/blog/`, `/aulas/`, `/sophie/`, `/vendas/`,
`/wp/` etc.) não fazem parte deste projeto. Ao substituir o WordPress, não apague essas pastas.

## Como a migração foi feita (referência)

1. `node scripts/exportar-wordpress.mjs`: percorreu o site no ar (sitemaps do Rank Math + links internos) e salvou
   o HTML de cada página e todos os arquivos referenciados em `.cache/raw/`. Usa o cabeçalho `PageSpeed: off` para
   receber os arquivos originais, sem as otimizações do mod_pagespeed do servidor.
2. `node scripts/gerar-estatico.mjs`: transformou a captura em `site/`: removeu o que dependia do WordPress
   (feeds, wp-json, oEmbed, scripts do mod_pagespeed, anti-spam CleanTalk), trocou URLs absolutas por caminhos
   da raiz (canonical, Open Graph e dados estruturados continuam absolutos para SEO), apontou os formulários para
   `api/formulario.php` e gerou `404.html`, `sitemap.xml`, `robots.txt` e `.htaccess`.

Esses scripts só funcionam enquanto o WordPress estiver no ar. Depois de desligado, **`site/` é a fonte oficial**:
edite direto nela. Rodar a exportação de novo apagaria as edições feitas em `site/`.

O código WordPress original (core, tema, plugins, uploads) está no histórico do git (branch `main`, commit `6d9e9bee`).
