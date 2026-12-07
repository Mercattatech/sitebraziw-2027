# Site Braziw — WordPress (2027)

Repositório oficial do site principal da **Braziw** em WordPress + Elementor Pro (`hello-elementor`).

## Estrutura do Repositório

- **Raiz (`/`):** Core do WordPress, `.htaccess`, `wp-config-sample.php` e arquivos de entrada.
- **`wp-content/themes/`:** Tema ativo `hello-elementor` (incluindo ajustes customizados em `functions.php`) e temas padrão.
- **`wp-content/plugins/` e `mu-plugins/`:** Plugins do site (Elementor, Elementor Pro, Rank Math SEO, Code Snippets, WP Mail SMTP Pro, etc.).
- **`wp-content/uploads/`:** Mídias, imagens e assets gerados do site principal.
- **`wp-content/languages/`:** Arquivos de tradução (`pt_BR`).

### Itens ignorados por segurança e organização (`.gitignore`)

- **Credenciais e segredos:** `wp-config.php`, `wp-content/wp-defender-secrets.php`, `.env*`.
- **Banco de dados:** dumps `.sql` / `.sql.gz` não são versionados neste repositório.
- **Caches, backups e quarentena:** `wp-content/cache/`, `wp-content/upgrade/`, `wp-content/ai1wm-backups/`, `wp-content/uploads/unlimited_elements_cache/`, `wp-content/uploads/wpo/`, `wp-content/uploads/wp-defender/`, `wpfm-private-backups/` e logs.
- **Subsites e pastas legadas:** `aulas/`, `blog/`, `old/`, `sitenovo/`, `sophie/`, `sophie-antigo/`, `vendas/`, `wp/`, `cgi-bin/`.

## Como rodar em ambiente local (`localhost`)

1. **Configurar o `wp-config.php`:**
   - Copie `wp-config-sample.php` para `wp-config.php` e preencha os dados do seu banco MariaDB/MySQL local (`DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST`).
   - Em ambiente local, recomenda-se definir:
     ```php
     define( 'WP_CACHE', false );
     define( 'DISABLE_WP_CRON', true );
     define( 'WP_HTTP_BLOCK_EXTERNAL', true );
     define( 'WP_HOME', 'http://localhost:8080' );
     define( 'WP_SITEURL', 'http://localhost:8080' );
     ```
2. **Importar o banco de dados:**
   - Crie o banco local (ex.: `braziw05` em `utf8mb4_unicode_ci`) e importe o dump SQL mais recente.
   - Atualize `siteurl`, `home` e as referências de domínio para `http://localhost:8080` de forma *serialization-safe*.
3. **Subir o servidor PHP:**
   - Utilize PHP 8.2+ com extensões WordPress (`mysqli`, `pdo_mysql`, `curl`, `gd`, `mbstring`, `intl`, `zip`, `openssl`, `fileinfo`, `exif`) e OPcache ativado:
     ```bash
     php -S localhost:8080 -t . router.php
     ```
   - Caso utilize o ambiente portátil já configurado fora do repositório (`../.local-env`), basta executar `start-localhost.bat`.
