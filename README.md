# Febrosh

Assistente da família, no espírito de um mordomo digital, publicado em `https://itthrive.com.br/febrosh`. O nome vem dos sobrenomes **Fe**itosa, **Bro**mmonchenkel, **S**pina e **H**orvath.

Visual, voz e textos são originais. Nada aqui usa material de filmes.

## Como funciona

- Hospedagem compartilhada da HostGator: PHP 8.2 puro, MySQL e cPanel. Sem Node em produção.
- Cada pessoa entra com o próprio login, criado por convite do administrador.
- O cérebro será a API do Claude, com chave paga por uso, e pesquisa na internet.
- Imagens e vídeos serão gerados pela API da Runway.

## Fases

| Fase | Entrega | Situação |
|---|---|---|
| 1 | Banco, login por convite, perfis e histórico de ações | testada em Apache e MariaDB locais; falta publicar na HostGator |
| 2 | Conversa com o Claude, pesquisa na internet, memória por pessoa, limites de uso | a fazer |
| 3 | Voz no navegador | a fazer |
| 4 | Rosto 3D, painéis e versão para celular | a fazer |
| 5 | Imagens e vídeos pela Runway | a fazer |
| 6 | Tarefas, lembretes e consumo no painel do administrador | a fazer |

## Publicar

Siga o [`febrosh/LEIA-ME.md`](febrosh/LEIA-ME.md). O conteúdo da pasta `febrosh/` vai para `public_html/febrosh`.

## Testes

`tests/fase1.php` percorre o sistema de ponta a ponta contra um servidor de verdade: arquivos internos negados, instalação, login, CSRF, convites, perfis, sessões, limite de tentativas e auditoria. Ele apaga o banco configurado e só roda se o nome do banco contiver `teste`.

```bash
php tests/fase1.php http://127.0.0.1:8080/febrosh
```

## Histórico

A primeira versão, em Node e voltada a rodar no computador pessoal, foi substituída quando o projeto mudou para uso da família na HostGator. Ela continua no histórico do Git, no primeiro commit.
