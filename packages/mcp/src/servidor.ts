import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { z } from "zod";
import type { Fato, Memoria } from "./memoria.js";
import type { Tarefa, Tarefas } from "./tarefas.js";

type Resposta = { content: Array<{ type: "text"; text: string }>; isError?: boolean };

const ok = (text: string): Resposta => ({ content: [{ type: "text", text }] });

function seguro<A>(fn: (args: A) => string): (args: A) => Promise<Resposta> {
  return async (args) => {
    try {
      return ok(fn(args));
    } catch (e) {
      return { content: [{ type: "text", text: e instanceof Error ? e.message : "Erro desconhecido." }], isError: true };
    }
  };
}

const descreverFato = (f: Fato): string =>
  `[${f.id}] ${f.titulo}${f.tags.length ? ` (${f.tags.join(", ")})` : ""}\n${f.conteudo}`;

const descreverTarefa = (t: Tarefa): string =>
  `#${t.id} [${t.status}] ${t.titulo}${t.prazo ? ` — prazo ${t.prazo}` : ""}${t.notas ? `\n   ${t.notas}` : ""}`;

export function criarServidor(memoria: Memoria, tarefas: Tarefas): McpServer {
  const servidor = new McpServer({ name: "febrosh", version: "0.1.0" });

  servidor.registerTool(
    "lembrar",
    {
      description:
        "Guarda um fato duradouro na memória do Febrosh (preferências, pessoas, projetos, decisões). Lembrar de novo com o mesmo título atualiza o fato. Nunca guarde senhas, chaves ou tokens.",
      inputSchema: {
        titulo: z.string().describe("Título curto do fato; vira o identificador"),
        conteudo: z.string().describe("O fato, em uma ou poucas frases"),
        tags: z.array(z.string()).optional().describe("Etiquetas opcionais"),
      },
    },
    seguro((a) => `Guardado.\n${descreverFato(memoria.lembrar(a))}`),
  );

  servidor.registerTool(
    "buscar",
    {
      description: "Procura fatos na memória do Febrosh por palavras. Consulta vazia lista os mais recentes.",
      inputSchema: {
        consulta: z.string().describe("Palavras a procurar"),
        limite: z.number().int().min(1).max(50).optional(),
      },
    },
    seguro((a) => {
      const achados = memoria.buscar(a.consulta, a.limite ?? 10);
      return achados.length ? achados.map(descreverFato).join("\n\n") : "Nada encontrado na memória.";
    }),
  );

  servidor.registerTool(
    "esquecer",
    {
      description: "Apaga um fato da memória pelo identificador (o texto entre colchetes devolvido por buscar).",
      inputSchema: { id: z.string().describe("Identificador do fato") },
    },
    seguro((a) => (memoria.esquecer(a.id) ? `Fato "${a.id}" apagado.` : `Não há fato com o identificador "${a.id}".`)),
  );

  servidor.registerTool(
    "criar_tarefa",
    {
      description: "Cria uma tarefa na lista do Febrosh.",
      inputSchema: {
        titulo: z.string(),
        notas: z.string().optional(),
        prazo: z.string().optional().describe("Data e hora em ISO, como 2026-03-15T09:00"),
      },
    },
    seguro((a) => `Tarefa criada.\n${descreverTarefa(tarefas.criar(a))}`),
  );

  servidor.registerTool(
    "listar_tarefas",
    {
      description: "Lista as tarefas do Febrosh. Por padrão, só as abertas.",
      inputSchema: { status: z.enum(["aberta", "concluida", "todas"]).optional() },
    },
    seguro((a) => {
      const lista = tarefas.listar(a.status ?? "aberta");
      return lista.length ? lista.map(descreverTarefa).join("\n") : "Nenhuma tarefa.";
    }),
  );

  servidor.registerTool(
    "concluir_tarefa",
    {
      description: "Marca uma tarefa como concluída pelo número.",
      inputSchema: { id: z.number().int().positive() },
    },
    seguro((a) => {
      const t = tarefas.concluir(a.id);
      return t ? `Concluída.\n${descreverTarefa(t)}` : `Não há tarefa número ${a.id}.`;
    }),
  );

  return servidor;
}
