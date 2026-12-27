<?php
// app/controllers/AdminController.php — pessoas, convites e histórico (só administrador)
declare(strict_types=1);

final class AdminController
{
    public static function painel(): never
    {
        $admin = Auth::exigirAdmin();
        $pdo = Database::get();
        $usuarios = $pdo->query('SELECT id, nome, email, perfil, ativo, ultimo_login_em, criado_em FROM usuarios ORDER BY nome')->fetchAll();
        $convites = $pdo->query('SELECT id, para_quem, expira_em, criado_em FROM convites WHERE usado_em IS NULL AND revogado_em IS NULL AND expira_em > NOW() ORDER BY id DESC')->fetchAll();
        $historico = $pdo->query('SELECT a.criado_em, a.acao, a.detalhe, u.nome FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id ORDER BY a.id DESC LIMIT 25')->fetchAll();
        $linkNovo = $_SESSION['convite_link'] ?? null;
        unset($_SESSION['convite_link']);
        view('admin', [
            'titulo' => 'Administração', 'usuario' => $admin, 'usuarios' => $usuarios,
            'convites' => $convites, 'historico' => $historico, 'linkNovo' => $linkNovo,
        ]);
    }

    public static function criarConvite(): never
    {
        $admin = Auth::exigirAdmin();
        csrf_validar();
        $token = bin2hex(random_bytes(24));
        $expira = date('Y-m-d H:i:s', time() + CONVITE_VALIDADE_DIAS * 86400);
        $pdo = Database::get();
        // Só o hash vai para o banco: quem ler a tabela não consegue usar o convite.
        $pdo->prepare('INSERT INTO convites (token_hash, para_quem, criado_por, expira_em) VALUES (?, ?, ?, ?)')
            ->execute([hash('sha256', $token), mb_substr(post('para_quem'), 0, 80), $admin['id'], $expira]);
        auditar((int) $admin['id'], 'convite_criado', 'convite ' . $pdo->lastInsertId());
        $_SESSION['convite_link'] = url_absoluta('convite/' . $token);
        redirect('admin');
    }

    public static function revogarConvite(): never
    {
        $admin = Auth::exigirAdmin();
        csrf_validar();
        $id = (int) post('id');
        Database::get()->prepare('UPDATE convites SET revogado_em = NOW() WHERE id = ? AND usado_em IS NULL AND revogado_em IS NULL')->execute([$id]);
        auditar((int) $admin['id'], 'convite_revogado', 'convite ' . $id);
        flash('ok', 'Convite cancelado.');
        redirect('admin');
    }

    /** Ativa, desativa ou muda o perfil de uma pessoa. O administrador não altera a si mesmo. */
    public static function alterarUsuario(): never
    {
        $admin = Auth::exigirAdmin();
        csrf_validar();
        $id = (int) post('id');
        $acao = post('acao');
        if ($id === (int) $admin['id']) {
            flash('erro', 'Você não pode alterar a própria conta por aqui.');
            redirect('admin');
        }
        $sql = match ($acao) {
            'desativar' => 'UPDATE usuarios SET ativo = 0, sessao_versao = sessao_versao + 1 WHERE id = ?',
            'ativar'    => 'UPDATE usuarios SET ativo = 1 WHERE id = ?',
            'tornar_admin'  => "UPDATE usuarios SET perfil = 'admin' WHERE id = ?",
            'tornar_membro' => "UPDATE usuarios SET perfil = 'membro', sessao_versao = sessao_versao + 1 WHERE id = ?",
            default => null,
        };
        if ($sql === null) {
            erro_pagina(422, 'Ação inválida.');
        }
        Database::get()->prepare($sql)->execute([$id]);
        auditar((int) $admin['id'], 'usuario_' . $acao, 'usuário ' . $id);
        flash('ok', 'Alteração feita.');
        redirect('admin');
    }
}
