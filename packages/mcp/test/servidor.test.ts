import assert from "node:assert/strict";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { test } from "node:test";
import { fileURLToPath } from "node:url";
import { Client } from "@modelcontextprotocol/sdk/client/index.js";
import { StdioClientTransport } from "@modelcontextprotocol/sdk/client/stdio.js";

const entrada = path.join(path.dirname(fileURLToPath(import.meta.url)), "..", "src", "index.js");

async function conectar(raiz: string): Promise<Client> {
  const cliente = new Client({ name: "teste", version: "0" });
  await cliente.connect(
    new StdioClientTransport({ command: process.execPath, args: [entrada], env: { ...process.env, FEBROSH_HOME: raiz } as Record<string, string>, stderr: "ignore" }),
  );
  return cliente;
}

function texto(r: unknown): string {
  const c = (r as { content?: Array<{ text?: string }> }).content;
  return c?.[0]?.text ?? "";
}

test("servidor MCP real: salva em uma conexão e recupera em outra", async () => {
  const raiz = fs.mkdtempSync(path.join(os.tmpdir(), "febrosh-srv-"));
  const a = await conectar(raiz);
  const nomes = (await a.listTools()).tools.map((t) => t.name).sort();
  assert.deepEqual(nomes, ["buscar", "concluir_tarefa", "criar_tarefa", "esquecer", "lembrar", "listar_tarefas"]);
  await a.callTool({ name: "lembrar", arguments: { titulo: "Time do coração", conteudo: "Torce para o São Caetano." } });
  await a.callTool({ name: "criar_tarefa", arguments: { titulo: "Ligar para a escola" } });
  const recusa = await a.callTool({ name: "lembrar", arguments: { titulo: "Banco", conteudo: "senha: 1234" } });
  assert.equal(recusa.isError, true);
  assert.match(texto(recusa), /Recusado/);
  await a.close();

  const b = await conectar(raiz);
  assert.match(texto(await b.callTool({ name: "buscar", arguments: { consulta: "coracao" } })), /São Caetano/);
  assert.match(texto(await b.callTool({ name: "listar_tarefas", arguments: {} })), /Ligar para a escola/);
  assert.match(texto(await b.callTool({ name: "esquecer", arguments: { id: "time-do-coracao" } })), /apagado/);
  assert.match(texto(await b.callTool({ name: "buscar", arguments: { consulta: "coracao" } })), /Nada encontrado/);
  assert.equal((await b.callTool({ name: "esquecer", arguments: { id: "../../x" } })).isError, true);
  await b.close();
  assert.ok(fs.existsSync(path.join(raiz, "data", "febrosh.sqlite")));
});
