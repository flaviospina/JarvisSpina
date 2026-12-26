// Mostra o que o Febrosh precisa saber sobre este computador. Só lê; não altera nada.
import fs from "node:fs";
import os from "node:os";
import { entradaMcp, rodar, versaoNodeOk } from "./comum.mjs";

const linha = (nome, valor) => console.log(`${nome.padEnd(22)} ${valor}`);
const versao = (comando) => {
  const r = rodar(comando);
  return r.ok ? r.saida.split(/\r?\n/)[0] : "não encontrado";
};

console.log("Diagnóstico do Febrosh\n");
linha("Sistema", `${os.type()} ${os.release()} (${os.arch()})`);
linha("Memória", `${(os.totalmem() / 2 ** 30).toFixed(1)} GB`);
linha("Processador", `${os.cpus()[0]?.model ?? "?"} × ${os.cpus().length}`);
linha("Node", `${process.versions.node}${versaoNodeOk() ? "" : "  (antigo: precisa de 22.13+)"}`);
linha("npm", versao("npm --version"));
linha("Claude Code", versao("claude --version"));
linha("Python", versao(process.platform === "win32" ? "py --version" : "python3 --version"));
linha("Git", versao("git --version"));
linha("Tailscale", versao("tailscale version"));
linha("Ollama", versao("ollama --version"));
if (process.platform === "win32") {
  linha("Placa de vídeo", versao('powershell -NoProfile -Command "(Get-CimInstance Win32_VideoController).Name -join \', \'"'));
  linha("Scripts PowerShell", versao('powershell -NoProfile -Command "Get-ExecutionPolicy"'));
}
linha("Servidor MCP compilado", fs.existsSync(entradaMcp) ? "sim" : "não");
const mcp = rodar("claude mcp list");
linha("MCP febrosh registrado", mcp.ok && /febrosh/.test(mcp.saida) ? "sim" : "não");
