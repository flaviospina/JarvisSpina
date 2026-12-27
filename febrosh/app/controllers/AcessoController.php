<?php
// app/controllers/AcessoController.php — instalação inicial, login, saída e cadastro por convite
declare(strict_types=1);

final class AcessoController
{
    /** Cria o primeiro administrador. Só funciona sem usuários e com a SETUP_KEY do .env. */
    public static function instalar(): never
    {
        $total = (int) Database::get()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        if ($total > 0 || strlen(SETUP_KEY) < 16) {
            erro_pagina(404, 'Página não encontrada.');
        }
        $erro = null;
        if (metodo() === 'POST') {
            csrf_validar();
            $nome = post('nome');
            $email = mb_strtolower(post('email'));
            $senha = (string) ($_POST['senha'] ?? '');
            if (!hash_equals(SETUP_KEY, post('chave'))) {
                auditar(null, 'instalacao_chave_errada');
                $erro = 'Chave de instalação incorreta.';
            } else {
                $erro = validar_nome_email($nome, $email) ?? validar_senha($senha, (string) ($_POST['senha2'] ?? ''));
            }
            if ($erro === null) {
                $pdo = Database::get();
                $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'admin')")
                    ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
                $id = (int) $pdo->lastInsertId();
                auditar($id, 'instalacao_concluida');
                Auth::abrirSessao($id, 1);
                flash('ok', 'Administrador criado. Agora apague a linha SETUP_KEY do arquivo .env.');
                redirect('');
            }
        }
        view('instalar', ['titulo' => 'Instalação', 'erro' => $erro]);
    }

    public static function entrar(): never
    {
        if (Auth::usuario() !== null) {
            redirect('');
        }
        $erro = null;
        if (metodo() === 'POST') {
            csrf_validar();
            $erro = Auth::entrar(post('email'), (string) ($_POST['senha'] ?? ''));
            if ($erro === null) {
                redirect('');
            }
        }
        view('entrar', ['titulo' => 'Entrar', 'erro' => $erro, 'email' => post('email')], $erro ? 401 : 200);
    }

    public static function sair(): never
    {
        csrf_validar();
        $u = Auth::usuario();
        if ($u) {
            auditar((int) $u['id'], 'logout');
        }
        Auth::encerrarSessao();
        redirect('entrar');
    }

    /** Cadastro de um familiar a partir do link de convite. */
    public static function convite(string $token): never
    {
        $convite = self::conviteValido($token);
        if ($convite === null) {
            erro_pagina(404, 'Este convite não existe, já foi usado ou expirou. Peça um novo ao administrador.');
        }
        $erro = null;
        $nome = $convite['para_quem'];
        $email = '';
        if (metodo() === 'POST') {
            csrf_validar();
            $nome = post('nome');
            $email = mb_strtolower(post('email'));
            $senha = (string) ($_POST['senha'] ?? '');
            $erro = validar_nome_email($nome, $email) ?? validar_senha($senha, (string) ($_POST['senha2'] ?? ''));
            if ($erro === null) {
                $pdo = Database::get();
                $pdo->beginTransaction();
                try {
                    // Marca o convite primeiro; se dois usarem ao mesmo tempo, só um altera a linha.
                    $st = $pdo->prepare('UPDATE convites SET usado_em = NOW() WHERE id = ? AND usado_em IS NULL AND revogado_em IS NULL AND expira_em > NOW()');
                    $st->execute([$convite['id']]);
                    if ($st->rowCount() !== 1) {
                        throw new RuntimeException('convite');
                    }
                    $pdo->prepare("INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, 'membro')")
                        ->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]);
                    $id = (int) $pdo->lastInsertId();
                    $pdo->prepare('UPDATE convites SET usado_por = ? WHERE id = ?')->execute([$id, $convite['id']]);
                    $pdo->commit();
                    auditar($id, 'cadastro_por_convite', 'convite ' . $convite['id']);
                    Auth::abrirSessao($id, 1);
                    flash('ok', 'Cadastro concluído. Seja bem-vindo.');
                    redirect('');
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    if ($ex instanceof PDOException && $ex->getCode() === '23000') {
                        $erro = 'Não foi possível concluir o cadastro com este e-mail. Use outro ou fale com o administrador.';
                    } elseif ($ex->getMessage() === 'convite') {
                        erro_pagina(404, 'Este convite acabou de ser usado ou expirou.');
                    } else {
                        throw $ex;
                    }
                }
            }
        }
        view('convite', ['titulo' => 'Cadastro', 'erro' => $erro, 'nome' => $nome, 'email' => $email, 'token' => $token]);
    }

    private static function conviteValido(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        $st = Database::get()->prepare('SELECT id, para_quem FROM convites WHERE token_hash = ? AND usado_em IS NULL AND revogado_em IS NULL AND expira_em > NOW()');
        $st->execute([hash('sha256', $token)]);
        return $st->fetch() ?: null;
    }
}
