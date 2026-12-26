// Registra o servidor MCP febrosh no Claude Desktop, com backup do arquivo de configuração.
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { entradaMcp } from "./comum.mjs";

function arquivoConfig() {
  if (process.platform === "win32") return path.join(process.env.APPDATA ?? path.join(os.homedir(), "AppData", "Roaming"), "Claude", "claude_desktop_config.json");
  if (process.platform === "darwin") return path.join(os.homedir(), "Library", "Application Support", "Claude", "claude_desktop_config.json");
  return path.join(os.homedir(), ".config", "Claude", "claude_desktop_config.json");
}

const arquivo = process.env.FEBROSH_DESKTOP_CONFIG ?? arquivoConfig();
if (!fs.existsSync(entradaMcp)) {
  console.error("O servidor MCP ainda não foi compilado. Rode primeiro o instalador.");
  process.exit(1);
}
if (!fs.existsSync(path.dirname(arquivo))) {
  console.error(`Pasta do Claude Desktop não encontrada: ${path.dirname(arquivo)}\nO Claude Desktop está instalado? Nada foi alterado.`);
  process.exit(1);
}

let config = {};
if (fs.existsSync(arquivo)) {
  const original = fs.readFileSync(arquivo, "utf8");
  try {
    config = original.trim() ? JSON.parse(original) : {};
  } catch {
    console.error(`O arquivo ${arquivo} não é um JSON válido. Nada foi alterado.`);
    process.exit(1);
  }
  const copia = `${arquivo}.backup-${new Date().toISOString().replace(/[:.]/g, "-")}`;
  fs.writeFileSync(copia, original, "utf8");
  console.log(`Backup salvo em ${copia}`);
}
if (typeof config !== "object" || config === null || Array.isArray(config)) {
  console.error("Formato inesperado do arquivo de configuração. Nada foi alterado.");
  process.exit(1);
}

config.mcpServers = { ...(config.mcpServers ?? {}), febrosh: { command: "node", args: [entradaMcp] } };
fs.writeFileSync(arquivo, `${JSON.stringify(config, null, 2)}\n`, "utf8");
console.log(`Servidor febrosh registrado em ${arquivo}\nFeche o Claude Desktop por completo e abra de novo.`);
