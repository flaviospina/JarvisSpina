<?php
// index.php — porta de entrada: carrega o sistema e encaminha a rota
declare(strict_types=1);

require __DIR__ . '/app/config.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/Auth.php';
require __DIR__ . '/app/controllers/AcessoController.php';
require __DIR__ . '/app/controllers/ContaController.php';
require __DIR__ . '/app/controllers/AdminController.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Cache-Control: no-store');

set_exception_handler(static function (Throwable $ex): void {
    error_log('[febrosh] ' . get_class($ex) . ': ' . $ex->getMessage() . ' em ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Febrosh</title><p>O Febrosh encontrou um erro e não concluiu o pedido. Tente de novo em instantes.</p>';
});

Auth::iniciarSessao();

// Rota: vem do .htaccess (?rota=) ou do próprio endereço.
$rota = $_GET['rota'] ?? null;
if (!is_string($rota)) {
    $caminho = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $rota = BASE_PATH !== '' && str_starts_with($caminho, BASE_PATH) ? substr($caminho, strlen(BASE_PATH)) : $caminho;
}
$rota = trim($rota, '/');
$metodo = metodo();

// [método, rota] => ação
$rotas = [
    'GET '               => [ContaController::class, 'inicio'],
    'GET entrar'         => [AcessoController::class, 'entrar'],
    'POST entrar'        => [AcessoController::class, 'entrar'],
    'POST sair'          => [AcessoController::class, 'sair'],
    'GET instalar'       => [AcessoController::class, 'instalar'],
    'POST instalar'      => [AcessoController::class, 'instalar'],
    'GET conta'          => [ContaController::class, 'conta'],
    'POST conta/senha'   => [ContaController::class, 'trocarSenha'],
    'POST conta/sair-de-todos' => [ContaController::class, 'sairDeTodos'],
    'GET admin'          => [AdminController::class, 'painel'],
    'POST admin/convites'         => [AdminController::class, 'criarConvite'],
    'POST admin/convites/revogar' => [AdminController::class, 'revogarConvite'],
    'POST admin/usuarios'         => [AdminController::class, 'alterarUsuario'],
];

if (preg_match('#^convite/([a-f0-9]{1,64})$#', $rota, $m) && in_array($metodo, ['GET', 'POST'], true)) {
    AcessoController::convite($m[1]);
}
$acao = $rotas[$metodo . ' ' . $rota] ?? null;
if ($acao === null) {
    erro_pagina(404, 'Página não encontrada.');
}
$acao();
