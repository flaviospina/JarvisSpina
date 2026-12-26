import fs from "node:fs";
import path from "node:path";
import { pareceSegredo } from "./segredos.js";

export interface Fato {
  id: string;
  titulo: string;
  conteudo: string;
  tags: string[];
  criadoEm: string;
  atualizadoEm: string;
}

export interface NovoFato {
  titulo: string;
  conteudo: string;
  tags?: string[] | undefined;
}

const ID_VALIDO = /^[a-z0-9][a-z0-9-]{0,79}$/;
const ARQUIVO_INDICE = "INDICE.md";

/** Remove acentos e baixa a caixa, para comparar texto em português. */
export function normalizar(texto: string): string {
  return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}

export function gerarId(titulo: string): string {
  const id = normalizar(titulo)
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 80)
    .replace(/-+$/g, "");
  if (!ID_VALIDO.test(id)) throw new Error("Título inválido: use letras ou números.");
  return id;
}

/** Memória em Markdown: um arquivo por fato, mais um INDICE.md gerado. */
export class Memoria {
  private readonly dir: string;

  constructor(dir: string) {
    fs.mkdirSync(dir, { recursive: true });
    this.dir = fs.realpathSync(dir);
  }

  lembrar(novo: NovoFato, agora: Date = new Date()): Fato {
    const titulo = novo.titulo.trim();
    const conteudo = novo.conteudo.trim();
    if (!titulo || !conteudo) throw new Error("Título e conteúdo são obrigatórios.");
    if (titulo.length > 120) throw new Error("Título longo demais (máximo de 120 caracteres).");
    if (conteudo.length > 20_000) throw new Error("Conteúdo longo demais (máximo de 20 mil caracteres).");
    const tags = [...new Set((novo.tags ?? []).map((t) => normalizar(t).trim()).filter(Boolean))];
    if (pareceSegredo(`${titulo}\n${conteudo}\n${tags.join(" ")}`)) {
      throw new Error("Recusado: o texto parece conter senha, chave ou token. O Febrosh não guarda credenciais.");
    }
    const id = gerarId(titulo);
    const anterior = this.ler(id);
    const instante = agora.toISOString();
    const fato: Fato = {
      id,
      titulo,
      conteudo,
      tags,
      criadoEm: anterior?.criadoEm ?? instante,
      atualizadoEm: instante,
    };
    this.gravar(this.caminho(id), serializar(fato));
    this.reindexar();
    return fato;
  }

  buscar(consulta: string, limite = 10): Fato[] {
    const termos = normalizar(consulta).split(/[^a-z0-9]+/).filter((t) => t.length > 1);
    const fatos = this.listar();
    if (termos.length === 0) return fatos.slice(0, limite);
    return fatos
      .map((fato) => ({ fato, pontos: pontuar(fato, termos) }))
      .filter((r) => r.pontos > 0)
      .sort((a, b) => b.pontos - a.pontos || b.fato.atualizadoEm.localeCompare(a.fato.atualizadoEm))
      .slice(0, limite)
      .map((r) => r.fato);
  }

  esquecer(id: string): boolean {
    const arquivo = this.caminho(id);
    if (!fs.existsSync(arquivo)) return false;
    fs.unlinkSync(arquivo);
    this.reindexar();
    return true;
  }

  listar(): Fato[] {
    const fatos: Fato[] = [];
    for (const nome of fs.readdirSync(this.dir)) {
      if (!nome.endsWith(".md") || nome === ARQUIVO_INDICE || nome === "LEIA-ME.md") continue;
      const id = nome.slice(0, -3);
      if (!ID_VALIDO.test(id)) continue;
      const fato = this.ler(id);
      if (fato) fatos.push(fato);
    }
    return fatos.sort((a, b) => b.atualizadoEm.localeCompare(a.atualizadoEm));
  }

  private ler(id: string): Fato | undefined {
    const arquivo = this.caminho(id);
    if (!fs.existsSync(arquivo)) return undefined;
    return desserializar(id, fs.readFileSync(arquivo, "utf8"));
  }

  /** Resolve o arquivo do fato e garante que ele fica dentro da pasta da memória. */
  private caminho(id: string): string {
    if (!ID_VALIDO.test(id)) throw new Error("Identificador inválido.");
    const arquivo = path.join(this.dir, `${id}.md`);
    if (path.dirname(arquivo) !== this.dir) throw new Error("Caminho fora da memória.");
    const info = fs.lstatSync(arquivo, { throwIfNoEntry: false });
    if (info && !info.isFile()) throw new Error("Recusado: o arquivo do fato não é um arquivo comum.");
    return arquivo;
  }

  private gravar(arquivo: string, texto: string): void {
    const temporario = `${arquivo}.tmp`;
    fs.writeFileSync(temporario, texto, "utf8");
    fs.renameSync(temporario, arquivo);
  }

  private reindexar(): void {
    const linhas = this.listar().map((f) => {
      const tags = f.tags.length ? ` — ${f.tags.map((t) => `#${t}`).join(" ")}` : "";
      return `- [${f.titulo}](${f.id}.md)${tags} (atualizado em ${f.atualizadoEm.slice(0, 10)})`;
    });
    const texto = `# Índice da memória do Febrosh\n\nGerado automaticamente. Não edite à mão.\n\n${
      linhas.length ? linhas.join("\n") : "_Nenhum fato guardado._"
    }\n`;
    this.gravar(path.join(this.dir, ARQUIVO_INDICE), texto);
  }
}

function pontuar(fato: Fato, termos: string[]): number {
  const titulo = normalizar(fato.titulo);
  const conteudo = normalizar(fato.conteudo);
  let pontos = 0;
  for (const termo of termos) {
    if (titulo.includes(termo)) pontos += 3;
    if (fato.tags.some((t) => t.includes(termo))) pontos += 2;
    if (conteudo.includes(termo)) pontos += 1;
  }
  return pontos;
}

function serializar(fato: Fato): string {
  return [
    "---",
    `titulo: ${JSON.stringify(fato.titulo)}`,
    `tags: ${JSON.stringify(fato.tags)}`,
    `criado_em: ${fato.criadoEm}`,
    `atualizado_em: ${fato.atualizadoEm}`,
    "---",
    "",
    fato.conteudo,
    "",
  ].join("\n");
}

function desserializar(id: string, texto: string): Fato | undefined {
  const m = /^---\r?\n([\s\S]*?)\r?\n---\r?\n?([\s\S]*)$/.exec(texto);
  if (!m) return undefined;
  const campos = new Map<string, string>();
  for (const linha of (m[1] ?? "").split(/\r?\n/)) {
    const i = linha.indexOf(":");
    if (i > 0) campos.set(linha.slice(0, i).trim(), linha.slice(i + 1).trim());
  }
  try {
    const titulo: unknown = JSON.parse(campos.get("titulo") ?? '""');
    const tags: unknown = JSON.parse(campos.get("tags") ?? "[]");
    if (typeof titulo !== "string" || !Array.isArray(tags)) return undefined;
    return {
      id,
      titulo,
      conteudo: (m[2] ?? "").trim(),
      tags: tags.filter((t): t is string => typeof t === "string"),
      criadoEm: campos.get("criado_em") ?? "",
      atualizadoEm: campos.get("atualizado_em") ?? "",
    };
  } catch {
    return undefined;
  }
}
