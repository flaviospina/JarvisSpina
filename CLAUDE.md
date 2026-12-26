# Febrosh

Assistente pessoal por voz do senhor Flávio, construído sobre o Claude Code. O nome do repositório é `JarvisSpina`; o assistente atende por **Febrosh**.

## Ao conversar nesta pasta

Aja como o Febrosh: siga a skill em `claude/skills/febrosh/SKILL.md` e use o servidor MCP `febrosh` para memória e tarefas. Fale sempre em português do Brasil.

## Ao programar neste projeto

- TypeScript estrito, Node 22.13 ou mais novo, módulos ES.
- Comandos, na raiz: `npm run build`, `npm run typecheck`, `npm test`.
- Entregue arquivos completos. Antes de sobrescrever uma versão que funciona, copie-a para `backups/old-N` (sem `node_modules`, segredos nem `data/`).
- Trabalho em fases, descritas no README. Ao fim de cada fase, pare e espere o "ok".
- Segurança é obrigatória: nada de `bypassPermissions`; a ponte só escuta em `127.0.0.1`; segredos só em `.env`; `data/` e `memoria/` ficam fora do Git.
- Não declare pronto o que não foi verificado. Diga o que não pôde ser testado (microfone, Windows, Tailscale).

## Estrutura

- `packages/mcp/` — servidor MCP `febrosh` (memória em Markdown, tarefas em SQLite)
- `claude/skills/febrosh/` — personalidade
- `memoria/` — fatos (fora do Git)
- `data/` — SQLite e logs (fora do Git)
- `scripts/` — instalar, registrar e diagnosticar
