#!/usr/bin/env node
import path from "node:path";
import { fileURLToPath } from "node:url";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import { Memoria } from "./memoria.js";
import { criarServidor } from "./servidor.js";
import { Tarefas } from "./tarefas.js";

// Raiz do Febrosh: variável FEBROSH_HOME ou a pasta do projeto (quatro níveis acima de dist/src).
const aqui = path.dirname(fileURLToPath(import.meta.url));
const raiz = path.resolve(process.env["FEBROSH_HOME"] ?? path.join(aqui, "..", "..", "..", ".."));

const memoria = new Memoria(path.join(raiz, "memoria"));
const tarefas = new Tarefas(path.join(raiz, "data", "febrosh.sqlite"));
const servidor = criarServidor(memoria, tarefas);

await servidor.connect(new StdioServerTransport());
// stdout é o canal do protocolo; avisos vão para stderr.
console.error(`febrosh-mcp ativo. Raiz: ${raiz}`);
