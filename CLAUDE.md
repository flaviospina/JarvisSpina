# Febrosh

Assistente da família do senhor Flávio, publicado em `https://itthrive.com.br/febrosh`. O repositório se chama `JarvisSpina`; o assistente atende por **Febrosh**.

## Regras de trabalho

- Fale sempre em português do Brasil. Trate o usuário por "senhor Flávio".
- Trabalhe em fases (README). Ao fim de cada fase, pare e espere o "ok".
- Entregue arquivos completos e um `.zip` pronto para o cPanel. O senhor Flávio não usa terminal.
- Antes de sobrescrever uma versão que funciona, copie-a para `backups/old-N` (sem segredos).
- Não declare pronto o que não foi verificado. Diga o que não pôde ser testado (HostGator real, microfone).
- O repositório é público: nenhum segredo, dado pessoal ou senha de teste real entra no Git.

## Stack

- PHP 8.2 puro, sem framework e sem Composer; MySQL via PDO com prepared statements.
- HTML, CSS e JS sem build nas telas simples; React + Vite só se a interface exigir, enviado como build pronto.
- Comentários, telas e documentação em pt-BR. Tabelas e colunas em português, como já estão no `schema.sql`.

## Segurança

- Toda saída passa por `e()`. Todo POST valida CSRF. Senhas com `password_hash`.
- `.env`, `app/`, `sql/`, `logs/` e `storage/` nunca são servidos (ver `.htaccess`).
- A auditoria não guarda senha, token nem conteúdo de conversa.
- Dados de alunos, servidores ou membros da igreja não vão para serviços externos sem pedido expresso (LGPD).

## Estrutura

- `febrosh/` — o site (vai para `public_html/febrosh`)
  - `index.php` — rotas
  - `app/` — configuração, banco, autenticação, controllers e views
  - `sql/schema.sql` — tabelas
- `tests/fase1.php` — teste de ponta a ponta

## Testar

Requer Apache com `mod_rewrite` servindo `febrosh/` em `/febrosh`, MariaDB e um `febrosh/.env` apontando para um banco cujo nome contenha `teste`.

```bash
php tests/fase1.php http://127.0.0.1:8080/febrosh
```
