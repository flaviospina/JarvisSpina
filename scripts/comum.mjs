import { spawnSync } from "node:child_process";
import path from "node:path";
import { fileURLToPath } from "node:url";

export const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
export const entradaMcp = path.join(raiz, "packages", "mcp", "dist", "src", "index.js");

/** Roda um comando e devolve { ok, saida }. Usa o shell para achar .cmd no Windows. */
export function rodar(comando, { mostrar = false } = {}) {
  const r = spawnSync(comando, { cwd: raiz, shell: true, encoding: "utf8", stdio: mostrar ? "inherit" : "pipe" });
  return { ok: r.status === 0, saida: `${r.stdout ?? ""}${r.stderr ?? ""}`.trim() };
}

export function versaoNodeOk() {
  const [maior = 0, menor = 0] = process.versions.node.split(".").map(Number);
  return maior > 22 || (maior === 22 && menor >= 13);
}

export const aspas = (texto) => `"${texto}"`;
