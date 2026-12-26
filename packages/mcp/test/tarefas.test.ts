import assert from "node:assert/strict";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { test } from "node:test";
import { Tarefas } from "../src/tarefas.js";

test("cria, lista por prazo e conclui", () => {
  const t = new Tarefas(":memory:");
  t.criar({ titulo: "Sem prazo" });
  t.criar({ titulo: "Depois", prazo: "2026-05-02T09:00:00Z" });
  t.criar({ titulo: "Antes", prazo: "2026-05-01T09:00:00Z", notas: "levar documentos" });
  assert.deepEqual(t.listar().map((x) => x.titulo), ["Antes", "Depois", "Sem prazo"]);
  const feita = t.concluir(2);
  assert.equal(feita?.status, "concluida");
  assert.ok(feita?.concluidaEm);
  assert.deepEqual(t.listar().map((x) => x.titulo), ["Antes", "Sem prazo"]);
  assert.deepEqual(t.listar("concluida").map((x) => x.titulo), ["Depois"]);
  assert.equal(t.listar("todas").length, 3);
  assert.equal(t.concluir(99), undefined);
});

test("valida título e prazo", () => {
  const t = new Tarefas(":memory:");
  assert.throws(() => t.criar({ titulo: "  " }), /obrigatório/);
  assert.throws(() => t.criar({ titulo: "x", prazo: "amanhã cedo" }), /Prazo inválido/);
  assert.equal(t.listar().length, 0);
});

test("texto com aspas não vira SQL", () => {
  const t = new Tarefas(":memory:");
  const titulo = "x'); DROP TABLE tarefas;--";
  t.criar({ titulo });
  assert.equal(t.listar()[0]?.titulo, titulo);
});

test("tarefas sobrevivem a reinício", () => {
  const arquivo = path.join(fs.mkdtempSync(path.join(os.tmpdir(), "febrosh-db-")), "sub", "f.sqlite");
  const a = new Tarefas(arquivo);
  a.criar({ titulo: "Persistir" });
  a.fechar();
  const b = new Tarefas(arquivo);
  assert.equal(b.listar()[0]?.titulo, "Persistir");
  b.fechar();
});
