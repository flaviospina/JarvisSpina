<?php
// app/helpers.php — funções de apoio: saída, rotas, CSRF, avisos e auditoria
declare(strict_types=1);

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $caminho = ''): string
{
    return BASE_PATH . '/' . ltrim($caminho, '/');
}

function url_absoluta(string $caminho = ''): string
{
    return BASE_URL . '/' . ltrim($caminho, '/');
}

function redirect(string $caminho): never
{
    header('Location: ' . url($caminho), true, 303);
    exit;
}

function view(string $nome, array $dados = [], int $status = 200): never
{
    http_response_code($status);
    extract($dados, EXTR_SKIP);
    $arquivoView = APP_ROOT . '/app/views/' . $nome . '.php';
    require APP_ROOT . '/app/views/layout.php';
    exit;
}

function erro_pagina(int $status, string $mensagem): never
{
    view('erro', ['titulo' => 'Erro ' . $status, 'mensagem' => $mensagem], $status);
}

function metodo(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_validar(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        erro_pagina(403, 'Sua sessão expirou ou o formulário é inválido. Volte e tente de novo.');
    }
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function flash_ler(): array
{
    $avisos = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $avisos;
}

/** Registra uma ação. Nunca grave senha, token ou conteúdo de conversa aqui. */
function auditar(?int $usuarioId, string $acao, string $detalhe = ''): void
{
    $sql = 'INSERT INTO auditoria (usuario_id, acao, detalhe, ip) VALUES (?, ?, ?, ?)';
    Database::get()->prepare($sql)->execute([$usuarioId, $acao, mb_substr($detalhe, 0, 255), client_ip()]);
}

function validar_senha(string $senha, string $confirmacao): ?string
{
    if (mb_strlen($senha) < SENHA_MINIMA) {
        return 'A senha precisa ter pelo menos ' . SENHA_MINIMA . ' caracteres.';
    }
    if (strlen($senha) > 200) {
        return 'A senha é longa demais.';
    }
    if ($senha !== $confirmacao) {
        return 'A confirmação não confere com a senha.';
    }
    return null;
}

function validar_nome_email(string $nome, string $email): ?string
{
    if (mb_strlen($nome) < 2 || mb_strlen($nome) > 80) {
        return 'Informe o nome, com 2 a 80 caracteres.';
    }
    if (mb_strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Informe um e-mail válido.';
    }
    return null;
}

function data_br(?string $data): string
{
    return $data ? date('d/m/Y H:i', strtotime($data)) : '—';
}
