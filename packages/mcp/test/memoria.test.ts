import assert from "node:assert/strict";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { test } from "node:test";
import { gerarId, Memoria } from "../src/memoria.js";
import { pareceSegredo } from "../src/segredos.js";

const novaPasta = (): string => fs.mkdtempSync(path.join(os.tmpdir(), "febrosh-mem-"));

test("lembra, busca sem acento e esquece", () => {
  const dir = novaPasta();
  const m = new Memoria(dir);
  const f = m.lembrar({ titulo: "Café preferido", conteudo: "Prefere café coado, sem açúcar.", tags: ["Gostos"] });
  assert.equal(f.id, "cafe-preferido");
  assert.deepEqual(m.buscar("cafe").map((x) => x.id), ["cafe-preferido"]);
  assert.deepEqual(m.buscar("ACUCAR").map((x) => x.id), ["cafe-preferido"]);
  assert.equal(m.buscar("chá").length, 0);
  assert.match(fs.readFileSync(path.join(dir, "INDICE.md"), "utf8"), /Café preferido/);
  assert.equal(m.esquecer("cafe-preferido"), true);
  assert.equal(m.esquecer("cafe-preferido"), false);
  assert.equal(m.listar().length, 0);
  assert.match(fs.readFileSync(path.join(dir, "INDICE.md"), "utf8"), /Nenhum fato/);
});

test("um processo grava e outro lê a mesma pasta", () => {
  const dir = novaPasta();
  new Memoria(dir).lembrar({ titulo: "Aniversário da Ana", conteudo: "12 de maio." });
  assert.equal(new Memoria(dir).buscar("ana")[0]?.conteudo, "12 de maio.");
});

test("lembrar o mesmo título atualiza e preserva a data de criação", () => {
  const m = new Memoria(novaPasta());
  const a = m.lembrar({ titulo: "Carro", conteudo: "Azul." }, new Date("2026-01-01T00:00:00Z"));
  const b = m.lembrar({ titulo: "Carro", conteudo: "Prata." }, new Date("2026-02-01T00:00:00Z"));
  assert.equal(m.listar().length, 1);
  assert.equal(b.conteudo, "Prata.");
  assert.equal(b.criadoEm, a.criadoEm);
  assert.notEqual(b.atualizadoEm, a.atualizadoEm);
});

test("título mais relevante vem primeiro", () => {
  const m = new Memoria(novaPasta());
  m.lembrar({ titulo: "Mercado", conteudo: "Comprar projeto de pão." });
  m.lembrar({ titulo: "Projeto escola", conteudo: "Entrega em março." });
  assert.equal(m.buscar("projeto")[0]?.id, "projeto-escola");
});

test("recusa caminhos fora da memória", () => {
  const dir = novaPasta();
  const m = new Memoria(dir);
  const fora = path.join(path.dirname(dir), "fora.md");
  fs.writeFileSync(fora, "intacto");
  for (const id of ["../fora", "..\\fora", "/etc/passwd", "a/b", ".env", "", "INDICE"]) {
    if (id === "INDICE") continue;
    assert.throws(() => m.esquecer(id), /inválido/, `deveria recusar ${JSON.stringify(id)}`);
  }
  assert.equal(fs.readFileSync(fora, "utf8"), "intacto");
  assert.equal(gerarId("../../Etc Passwd"), "etc-passwd");
  assert.throws(() => gerarId("../.."), /inválido/);
});

test("não segue link simbólico plantado na memória", (t) => {
  const dir = novaPasta();
  const alvo = path.join(novaPasta(), "alvo.txt");
  fs.writeFileSync(alvo, "intacto");
  try {
    fs.symlinkSync(alvo, path.join(dir, "atalho.md"));
  } catch {
    t.skip("sem permissão para criar link simbólico");
    return;
  }
  const m = new Memoria(dir);
  assert.throws(() => m.lembrar({ titulo: "Atalho", conteudo: "x" }), /arquivo comum/);
  assert.throws(() => m.esquecer("atalho"), /arquivo comum/);
  assert.equal(fs.readFileSync(alvo, "utf8"), "intacto");
});

test("recusa guardar credenciais", () => {
  const m = new Memoria(novaPasta());
  const casos = [
    "A senha é Abacaxi123",
    "password: hunter2",
    "token = abc123def",
    "sk-ant-api03-AAAAAAAAAAAAAAAAAAAAAAAA",
    "-----BEGIN RSA PRIVATE KEY-----",
    "ghp_abcdefghijklmnopqrstuvwxyz0123",
  ];
  for (const c of casos) {
    assert.equal(pareceSegredo(c), true, c);
    assert.throws(() => m.lembrar({ titulo: "Acesso", conteudo: c }), /Recusado/);
  }
  assert.equal(m.listar().length, 0);
  assert.equal(pareceSegredo("Trocar a senha do Wi-Fi na sexta."), false);
  assert.equal(pareceSegredo("O token de acesso expira em março."), false);
});

test("valida campos obrigatórios", () => {
  const m = new Memoria(novaPasta());
  assert.throws(() => m.lembrar({ titulo: " ", conteudo: "x" }), /obrigatórios/);
  assert.throws(() => m.lembrar({ titulo: "x", conteudo: "" }), /obrigatórios/);
});
