<?php
// app/Auth.php — sessão, login com limite de tentativas e perfis
declare(strict_types=1);

final class Auth
{
    private static ?array $usuario = null;

    /** Hash de uma senha aleatória descartada; serve só para igualar o tempo de resposta. */
    private const HASH_FALSO = '$2y$10$pP3unNP/rVNK3WiPdPYf3uiqmBVUwSRAeykVp2EIKv/ILN8KTiDga';

    public static function iniciarSessao(): void
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with(BASE_URL, 'https://');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) SESSAO_OCIOSA_SEGUNDOS);
        // Pasta própria: em hospedagem compartilhada, a pasta padrão é limpa cedo demais.
        $pasta = APP_ROOT . '/storage/sessions';
        if (is_dir($pasta) && is_writable($pasta)) {
            session_save_path($pasta);
        }
        session_name('febrosh_sessao');
        session_set_cookie_params([
            'lifetime' => SESSAO_MAXIMA_SEGUNDOS,
            'path'     => BASE_PATH === '' ? '/' : BASE_PATH . '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $agora = time();
        if (isset($_SESSION['usuario_id'])) {
            $ocioso = $agora - (int) ($_SESSION['visto_em'] ?? 0);
            $idade = $agora - (int) ($_SESSION['login_em'] ?? 0);
            if ($ocioso > SESSAO_OCIOSA_SEGUNDOS || $idade > SESSAO_MAXIMA_SEGUNDOS) {
                self::encerrarSessao();
                session_start();
                flash('aviso', 'Sua sessão expirou. Entre de novo.');
            } else {
                $_SESSION['visto_em'] = $agora;
            }
        }
    }

    /** Usuário logado, conferido no banco a cada requisição. */
    public static function usuario(): ?array
    {
        if (self::$usuario !== null) {
            return self::$usuario;
        }
        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }
        $st = Database::get()->prepare('SELECT id, nome, email, perfil, ativo, sessao_versao FROM usuarios WHERE id = ?');
        $st->execute([(int) $_SESSION['usuario_id']]);
        $u = $st->fetch();
        // Conta desativada ou "sair de todos os aparelhos": a sessão deixa de valer.
        if (!$u || (int) $u['ativo'] !== 1 || (int) $u['sessao_versao'] !== (int) ($_SESSION['sessao_versao'] ?? 0)) {
            self::encerrarSessao();
            session_start();
            return null;
        }
        return self::$usuario = $u;
    }

    public static function exigirLogin(): array
    {
        $u = self::usuario();
        if ($u === null) {
            redirect('entrar');
        }
        return $u;
    }

    public static function exigirAdmin(): array
    {
        $u = self::exigirLogin();
        if ($u['perfil'] !== 'admin') {
            erro_pagina(403, 'Esta área é só do administrador.');
        }
        return $u;
    }

    public static function bloqueado(string $email): bool
    {
        $pdo = Database::get();
        $desde = date('Y-m-d H:i:s', time() - LOGIN_JANELA_MINUTOS * 60);
        $st = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE email = ? AND sucesso = 0 AND criado_em >= ?');
        $st->execute([$email, $desde]);
        if ((int) $st->fetchColumn() >= LOGIN_MAX_FALHAS_EMAIL) {
            return true;
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM login_tentativas WHERE ip = ? AND sucesso = 0 AND criado_em >= ?');
        $st->execute([client_ip(), $desde]);
        return (int) $st->fetchColumn() >= LOGIN_MAX_FALHAS_IP;
    }

    /** Tenta o login. Devolve null se entrou, ou a mensagem de erro. */
    public static function entrar(string $email, string $senha): ?string
    {
        $email = mb_strtolower(mb_substr($email, 0, 150));
        if (self::bloqueado($email)) {
            auditar(null, 'login_bloqueado', $email);
            return 'Muitas tentativas. Aguarde ' . LOGIN_JANELA_MINUTOS . ' minutos e tente de novo.';
        }
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT id, senha_hash, ativo, sessao_versao FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Compara sempre com algum hash, para o tempo de resposta não revelar se o e-mail existe.
        $hash = $u['senha_hash'] ?? self::HASH_FALSO;
        $confere = password_verify($senha, $hash);
        $ok = $u && $confere && (int) $u['ativo'] === 1;

        $pdo->prepare('INSERT INTO login_tentativas (email, ip, sucesso) VALUES (?, ?, ?)')
            ->execute([$email, client_ip(), $ok ? 1 : 0]);

        if (!$ok) {
            auditar($u ? (int) $u['id'] : null, 'login_falhou', $email);
            return 'E-mail ou senha incorretos.';
        }
        if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
                ->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
        }
        self::abrirSessao((int) $u['id'], (int) $u['sessao_versao']);
        $pdo->prepare('UPDATE usuarios SET ultimo_login_em = NOW() WHERE id = ?')->execute([$u['id']]);
        auditar((int) $u['id'], 'login');
        return null;
    }

    public static function abrirSessao(int $usuarioId, int $sessaoVersao): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuarioId;
        $_SESSION['sessao_versao'] = $sessaoVersao;
        $_SESSION['login_em'] = $_SESSION['visto_em'] = time();
        unset($_SESSION['csrf']);
        self::$usuario = null;
    }

    /** Invalida as sessões de todos os aparelhos e mantém a atual. */
    public static function sairDeTodos(int $usuarioId): void
    {
        $pdo = Database::get();
        $pdo->prepare('UPDATE usuarios SET sessao_versao = sessao_versao + 1 WHERE id = ?')->execute([$usuarioId]);
        $st = $pdo->prepare('SELECT sessao_versao FROM usuarios WHERE id = ?');
        $st->execute([$usuarioId]);
        $_SESSION['sessao_versao'] = (int) $st->fetchColumn();
        self::$usuario = null;
    }

    public static function encerrarSessao(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => 'Lax',
            ]);
            session_destroy();
        }
        self::$usuario = null;
    }
}
