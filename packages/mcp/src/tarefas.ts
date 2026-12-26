import fs from "node:fs";
import path from "node:path";
import { DatabaseSync } from "node:sqlite";

export type StatusTarefa = "aberta" | "concluida";

export interface Tarefa {
  id: number;
  titulo: string;
  notas: string;
  prazo: string | null;
  status: StatusTarefa;
  criadaEm: string;
  concluidaEm: string | null;
}

export interface NovaTarefa {
  titulo: string;
  notas?: string | undefined;
  prazo?: string | undefined;
}

interface Linha {
  id: number;
  titulo: string;
  notas: string;
  prazo: string | null;
  status: string;
  criada_em: string;
  concluida_em: string | null;
}

/** Tarefas em SQLite (módulo nativo do Node, sem dependência a compilar). */
export class Tarefas {
  private readonly db: DatabaseSync;

  constructor(arquivo: string) {
    if (arquivo !== ":memory:") fs.mkdirSync(path.dirname(arquivo), { recursive: true });
    this.db = new DatabaseSync(arquivo);
    this.db.exec(`
      CREATE TABLE IF NOT EXISTS tarefas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        titulo TEXT NOT NULL,
        notas TEXT NOT NULL DEFAULT '',
        prazo TEXT,
        status TEXT NOT NULL DEFAULT 'aberta' CHECK (status IN ('aberta','concluida')),
        criada_em TEXT NOT NULL,
        concluida_em TEXT
      );
    `);
  }

  criar(nova: NovaTarefa, agora: Date = new Date()): Tarefa {
    const titulo = nova.titulo.trim();
    if (!titulo) throw new Error("O título da tarefa é obrigatório.");
    if (titulo.length > 200) throw new Error("Título longo demais (máximo de 200 caracteres).");
    let prazo: string | null = null;
    if (nova.prazo !== undefined && nova.prazo.trim() !== "") {
      const data = new Date(nova.prazo);
      if (Number.isNaN(data.getTime())) throw new Error("Prazo inválido: use o formato ISO, como 2026-03-15T09:00.");
      prazo = data.toISOString();
    }
    const r = this.db
      .prepare("INSERT INTO tarefas (titulo, notas, prazo, criada_em) VALUES (?, ?, ?, ?)")
      .run(titulo, (nova.notas ?? "").trim(), prazo, agora.toISOString());
    const tarefa = this.obter(Number(r.lastInsertRowid));
    if (!tarefa) throw new Error("Falha ao criar a tarefa.");
    return tarefa;
  }

  listar(status: StatusTarefa | "todas" = "aberta"): Tarefa[] {
    const ordem = "ORDER BY status, prazo IS NULL, prazo, id";
    const linhas =
      status === "todas"
        ? this.db.prepare(`SELECT * FROM tarefas ${ordem}`).all()
        : this.db.prepare(`SELECT * FROM tarefas WHERE status = ? ${ordem}`).all(status);
    return (linhas as unknown as Linha[]).map(paraTarefa);
  }

  concluir(id: number, agora: Date = new Date()): Tarefa | undefined {
    this.db
      .prepare("UPDATE tarefas SET status = 'concluida', concluida_em = ? WHERE id = ? AND status = 'aberta'")
      .run(agora.toISOString(), id);
    return this.obter(id);
  }

  obter(id: number): Tarefa | undefined {
    const linha = this.db.prepare("SELECT * FROM tarefas WHERE id = ?").get(id) as unknown as Linha | undefined;
    return linha ? paraTarefa(linha) : undefined;
  }

  fechar(): void {
    this.db.close();
  }
}

function paraTarefa(l: Linha): Tarefa {
  return {
    id: l.id,
    titulo: l.titulo,
    notas: l.notas,
    prazo: l.prazo,
    status: l.status === "concluida" ? "concluida" : "aberta",
    criadaEm: l.criada_em,
    concluidaEm: l.concluida_em,
  };
}
