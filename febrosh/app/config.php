<?php
// app/config.php — lê o .env e define as constantes do sistema
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$envFile = getenv('FEBROSH_ENV_FILE') ?: APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $_ENV[$k] = trim($v, "\"'");
    }
}

define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
define('BASE_URL', rtrim($_ENV['BASE_URL'] ?? '', '/'));
define('BASE_PATH', rtrim((string) parse_url(BASE_URL, PHP_URL_PATH), '/'));
define('SETUP_KEY', $_ENV['SETUP_KEY'] ?? '');

// Regras de acesso
const SENHA_MINIMA = 10;
const LOGIN_MAX_FALHAS_EMAIL = 5;      // falhas por e-mail na janela
const LOGIN_MAX_FALHAS_IP = 20;        // falhas por endereço IP na janela
const LOGIN_JANELA_MINUTOS = 15;
const SESSAO_OCIOSA_SEGUNDOS = 7 * 86400;    // expira após 7 dias sem uso
const SESSAO_MAXIMA_SEGUNDOS = 30 * 86400;   // expira 30 dias após o login
const CONVITE_VALIDADE_DIAS = 7;

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/logs/php-error.log');
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
