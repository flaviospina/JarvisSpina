# Febrosh

Assistente pessoal por voz, no espírito de um mordomo digital, que usa o Claude Code como cérebro. O nome vem dos sobrenomes **Fe**itosa, **Bro**mmonchenkel, **S**pina e **H**orvath.

Visual, voz e textos são originais. Nada aqui usa material de filmes.

## Situação

| Fase | Entrega | Situação |
|---|---|---|
| 0 | Diagnóstico e plano | concluída |
| 1 | Febrosh dentro do Claude: personalidade, memória e tarefas por MCP | código pronto e testado em Linux; falta instalar e verificar no Windows |
| 2 | Ponte Node, Agent SDK, permissões, auditoria, login e chat web | a fazer |
| 3 | Voz em pt-BR | a fazer |
| 4 | Rosto 3D e painéis | a fazer |
| 5 | Acesso pela web com Tailscale Serve | a fazer |
| 6 | Modos Projeto e Computador | a fazer |
| 7 | Proatividade, agenda e e-mail | a fazer |
| 8 | Modo privado e instalação completa | a fazer |

## Requisitos

- Windows, macOS ou Linux
- Node 22 LTS, versão 22.13 ou mais nova
- Claude Code instalado e com login feito

## Instalar (Fase 1)

1. Baixe ou clone este repositório em uma pasta fixa, por exemplo `C:\Febrosh`.
2. Dê clique duplo em `scripts\instalar.cmd`.

O instalador verifica o Node, instala as dependências, compila, copia a skill `febrosh` para `%USERPROFILE%\.claude\skills` e registra o servidor MCP `febrosh` no Claude Code.

Outros atalhos de clique duplo:

- `scripts\diagnosticar.cmd` mostra versões, memória, placa de vídeo e o que está instalado. Só lê.
- `scripts\registrar-desktop.cmd` registra o mesmo servidor no Claude Desktop. Ele faz backup do `claude_desktop_config.json` antes de alterar. Rode só se quiser o Febrosh também no Desktop.

## Usar

No Claude Code ou no Claude Desktop:

- "Febrosh, lembre que a reunião de pais é toda primeira terça."
- "Febrosh, o que você sabe sobre a reunião de pais?"
- "Crie uma tarefa: enviar o relatório até sexta às 9h."

Para falar com a sessão do computador pelo celular, digite `/remote-control` no Claude Code e abra `claude.ai/code` ou o aplicativo Claude. Isso exige plano Pro, Max, Team ou Enterprise.

## Ferramentas do servidor MCP

| Ferramenta | Função |
|---|---|
| `lembrar` | Guarda um fato; o mesmo título atualiza |
| `buscar` | Procura fatos por palavras, sem depender de acento |
| `esquecer` | Apaga um fato pelo identificador |
| `criar_tarefa` | Cria tarefa, com notas e prazo opcionais |
| `listar_tarefas` | Lista abertas, concluídas ou todas |
| `concluir_tarefa` | Marca como concluída |

## Onde ficam os dados

- `memoria/` guarda um arquivo Markdown por fato e o `INDICE.md`. Fica fora do Git.
- `data/febrosh.sqlite` guarda as tarefas. Fica fora do Git.
- A variável `FEBROSH_HOME` muda a pasta raiz dos dados.

## Segurança já em vigor

- A memória recusa texto com cara de senha, chave ou token.
- Identificadores de fatos são validados; não há como ler ou apagar arquivo fora de `memoria/`, nem por link simbólico.
- As consultas ao SQLite usam parâmetros.

## Desenvolvimento

```bash
npm install
```

```bash
npm run typecheck
```

```bash
npm test
```

## Limitações conhecidas

- O módulo `node:sqlite` ainda emite um aviso de recurso experimental no Node 22. O aviso vai para o stderr e não afeta o protocolo.
- Os atalhos `.cmd`, o caminho do Claude Desktop no Windows e o Remote Control ainda não foram testados em um computador com Windows.
