/** Detecta texto com cara de credencial. O Febrosh nunca guarda senhas nem chaves. */
const PADROES: ReadonlyArray<RegExp> = [
  /-----BEGIN [A-Z ]*PRIVATE KEY-----/,
  /\bsk-[A-Za-z0-9_-]{20,}/,
  /\bgh[pousr]_[A-Za-z0-9]{20,}/,
  /\bAKIA[0-9A-Z]{16}\b/,
  /\beyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{5,}/,
  /\b(senha|password|passwd|token|secret|segredo|api[ _-]?key|chave de api|pin)\b\s*(é|eh|e|:|=)\s*\S+/i,
];

export function pareceSegredo(texto: string): boolean {
  return PADROES.some((p) => p.test(texto));
}
