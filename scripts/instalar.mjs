// Instala o Febrosh (Fase 1): dependências, compilação, skill e registro do MCP no Claude Code.
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { aspas, entradaMcp, raiz, rodar, versaoNodeOk } from "./comum.mjs";

const passo = (n, texto) => console.log(`\n[${n}/5] ${texto}`);
const falhar = (texto) => {
  console.error(`\nFALHOU: ${texto}`);
  process.exit(1);
};

passo(1, "Verificando o Node");
if (!versaoNodeOk()) falhar(`Node ${process.versions.node} é antigo. Instale o Node 22 LTS (22.13 ou mais novo) em nodejs.org.`);
console.log(`Node ${process.versions.node} — ok`);

passo(2, "Instalando dependências");
if (!rodar("npm install --no-fund --no-audit", { mostrar: true }).ok) falhar("npm install não concluiu.");

passo(3, "Compilando");
if (!rodar("npm run build", { mostrar: true }).ok || !fs.existsSync(entradaMcp)) falhar("A compilação não gerou o servidor MCP.");

passo(4, "Instalando a skill febrosh");
const destino = path.join(os.homedir(), ".claude", "skills", "febrosh");
fs.mkdirSync(destino, { recursive: true });
fs.cpSync(path.join(raiz, "claude", "skills", "febrosh"), destino, { recursive: true });
console.log(`Skill copiada para ${destino}`);

passo(5, "Registrando o servidor MCP no Claude Code");
if (!rodar("claude --version").ok) {
  console.log("Claude Code não encontrado neste computador. Instale-o e rode este instalador de novo.");
  process.exit(1);
}
rodar("claude mcp remove --scope user febrosh");
const registro = rodar(`claude mcp add --scope user febrosh -- node ${aspas(entradaMcp)}`);
if (!registro.ok) falhar(`claude mcp add recusou: ${registro.saida}`);
console.log(registro.saida || "Servidor registrado.");

console.log("\nPronto. Abra o Claude Code e peça: \"Febrosh, lembre que eu prefiro café sem açúcar\".");
