<?php
// app/controllers/ContaController.php — página inicial e conta da pessoa logada
declare(strict_types=1);

final class ContaController
{
    public static function inicio(): never
    {
        $u = Auth::exigirLogin();
        view('inicio', ['titulo' => 'Início', 'usuario' => $u]);
    }

    public static function conta(): never
    {
        $u = Auth::exigirLogin();
        view('conta', ['titulo' => 'Minha conta', 'usuario' => $u]);
    }

    public static function trocarSenha(): never
    {
        $u = Auth::exigirLogin();
        csrf_validar();
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = ?');
        $st->execute([$u['id']]);
        $nova = (string) ($_POST['senha'] ?? '');
        if (!password_verify((string) ($_POST['senha_atual'] ?? ''), (string) $st->fetchColumn())) {
            flash('erro', 'A senha atual não confere.');
        } elseif (($erro = validar_senha($nova, (string) ($_POST['senha2'] ?? ''))) !== null) {
            flash('erro', $erro);
        } else {
            $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
            // Trocar a senha derruba os outros aparelhos.
            Auth::sairDeTodos((int) $u['id']);
            auditar((int) $u['id'], 'senha_trocada');
            flash('ok', 'Senha trocada. Os outros aparelhos foram desconectados.');
        }
        redirect('conta');
    }

    public static function sairDeTodos(): never
    {
        $u = Auth::exigirLogin();
        csrf_validar();
        Auth::sairDeTodos((int) $u['id']);
        auditar((int) $u['id'], 'saiu_de_todos');
        flash('ok', 'Todos os outros aparelhos foram desconectados.');
        redirect('conta');
    }
}
