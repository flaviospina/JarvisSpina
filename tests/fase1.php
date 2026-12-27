<?php
// tests/fase1.php — teste de ponta a ponta da Fase 1 contra um servidor de verdade (Apache + MySQL)
// Uso: php tests/fase1.php http://127.0.0.1:8080/febrosh  (lê o banco e a SETUP_KEY de febrosh/.env)
// ATENÇÃO: apaga todos os dados do banco configurado. Use só em banco de teste.
declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8080/febrosh', '/');
$env = [];
foreach (file(__DIR__ . '/../febrosh/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    if (str_contains($l, '=') && !str_starts_with($l, '#')) { [$k, $v] = explode('=', $l, 2); $env[trim($k)] = trim($v); }
}
if (!str_contains($env['DB_NAME'], 'teste')) { fwrite(STDERR, "Recusado: o banco não é de teste.\n"); exit(2); }
$pdo = new PDO("mysql:host={$env['DB_HOST']};dbname={$env['DB_NAME']};charset=utf8mb4", $env['DB_USER'], $env['DB_PASS'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("SET time_zone = '-03:00'"); // mesma hora que o sistema usa
$pdo->exec('SET FOREIGN_KEY_CHECKS=0; TRUNCATE auditoria; TRUNCATE login_tentativas; TRUNCATE convites; TRUNCATE usuarios; SET FOREIGN_KEY_CHECKS=1');

$falhas = 0; $total = 0;
function ok(bool $cond, string $nome): void {
    global $falhas, $total; $total++;
    echo ($cond ? '  ok   ' : '  FALHOU ') . $nome . "\n";
    if (!$cond) $falhas++;
}

/** Navegador simulado: guarda cookies e lê o token CSRF das páginas. */
final class Navegador {
    private string $jar;
    public int $status = 0; public string $corpo = ''; public string $local = '';
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'fbr'); }
    public function ir(string $caminho, ?array $post = null): self {
        $ch = curl_init($this->base . '/' . ltrim($caminho, '/'));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => false]);
        if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
        $r = (string) curl_exec($ch);
        $this->status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $tam = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $cab = substr($r, 0, $tam); $this->corpo = substr($r, $tam);
        $this->local = preg_match('/^Location:\s*(\S+)/mi', $cab, $m) ? $m[1] : '';
        curl_close($ch);
        return $this;
    }
    public function csrf(string $pagina): string {
        $this->ir($pagina);
        return preg_match('/name="csrf" value="([a-f0-9]{64})"/', $this->corpo, $m) ? $m[1] : '';
    }
    /** Envia um formulário com o CSRF lido da página indicada. */
    public function enviar(string $pagina, string $destino, array $campos): self {
        return $this->ir($destino, $campos + ['csrf' => $this->csrf($pagina)]);
    }
    public function entrar(string $email, string $senha): self {
        return $this->enviar('entrar', 'entrar', ['email' => $email, 'senha' => $senha]);
    }
}
$novo = fn(): Navegador => new Navegador($base);
$SENHA = 'Senha-Longa-123';

echo "Arquivos internos\n";
foreach (['.env', '.env.example', 'app/config.php', 'app/views/layout.php', 'sql/schema.sql', 'logs/php-error.log', 'storage/sessions/', '.htaccess', 'LEIA-ME.md'] as $p) {
    ok($novo()->ir($p)->status === 403, "nega /$p");
}
ok($novo()->ir('assets/css/app.css')->status === 200, 'serve o CSS');

echo "Instalação\n";
$a = $novo();
ok($a->ir('')->status === 303 && str_ends_with($a->local, '/entrar'), 'anônimo é mandado para o login');
ok($a->ir('admin')->status === 303, 'anônimo não vê a administração');
$cad = ['nome' => 'Flávio', 'email' => 'admin@teste.local', 'senha' => $SENHA, 'senha2' => $SENHA];
ok(str_contains($a->enviar('instalar', 'instalar', $cad + ['chave' => 'errada'])->corpo, 'Chave de instalação incorreta'), 'recusa chave de instalação errada');
ok(str_contains($a->enviar('instalar', 'instalar', ['senha' => 'curta', 'senha2' => 'curta', 'chave' => $env['SETUP_KEY']] + $cad)->corpo, 'pelo menos'), 'recusa senha curta');
ok($a->ir('instalar', $cad + ['chave' => $env['SETUP_KEY']])->status === 403, 'recusa formulário sem CSRF');
ok((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0, 'nenhum usuário criado até aqui');
ok($a->enviar('instalar', 'instalar', $cad + ['chave' => $env['SETUP_KEY']])->status === 303, 'cria o administrador com a chave certa');
ok(str_contains($a->ir('')->corpo, 'Flávio'), 'administrador já entra logado');
ok($novo()->ir('instalar')->status === 404, 'instalação fecha depois do primeiro usuário');
$hash = (string) $pdo->query('SELECT senha_hash FROM usuarios LIMIT 1')->fetchColumn();
ok(!str_contains($hash, $SENHA) && password_verify($SENHA, $hash), 'senha gravada só como hash');

echo "Login\n";
$b = $novo();
ok($b->entrar('admin@teste.local', 'senha-errada-000')->status === 401 && str_contains($b->corpo, 'incorretos'), 'senha errada não entra');
ok($b->entrar('ninguem@teste.local', $SENHA)->status === 401 && str_contains($b->corpo, 'incorretos'), 'e-mail desconhecido dá a mesma mensagem');
ok($b->ir('entrar', ['email' => 'admin@teste.local', 'senha' => $SENHA])->status === 403, 'login sem CSRF é recusado');
ok($b->entrar('ADMIN@teste.local', $SENHA)->status === 303, 'senha certa entra (e-mail sem diferenciar maiúsculas)');
ok(str_contains($b->ir('admin')->corpo, 'Administração'), 'administrador vê a administração');

echo "Convites\n";
$b->enviar('admin', 'admin/convites', ['para_quem' => 'Ana <b>']);
$b->ir('admin');
ok(preg_match('#/convite/([a-f0-9]{48})#', $b->corpo, $m) === 1, 'gera link de convite');
$token = $m[1] ?? '';
ok(!str_contains($b->corpo, '<b>') , 'nome do convite sai escapado no HTML');
ok(!str_contains($b->ir('admin')->corpo, $token), 'link aparece uma única vez');
ok((int) $pdo->query("SELECT COUNT(*) FROM convites WHERE token_hash = '$token'")->fetchColumn() === 0, 'banco guarda só o hash do convite');
ok($novo()->ir('convite/' . str_repeat('a', 48))->status === 404, 'convite inventado não abre');
$c = $novo();
$ana = ['nome' => 'Ana', 'email' => 'ana@teste.local', 'senha' => $SENHA, 'senha2' => $SENHA];
ok(str_contains($c->enviar("convite/$token", "convite/$token", ['email' => 'admin@teste.local'] + $ana)->corpo, 'Não foi possível concluir'), 'e-mail repetido é recusado');
ok($c->enviar("convite/$token", "convite/$token", $ana)->status === 303, 'familiar se cadastra pelo convite');
ok(str_contains($c->ir('')->corpo, 'Ana'), 'familiar entra logado');
ok($novo()->ir("convite/$token")->status === 404, 'convite não pode ser usado duas vezes');
ok($pdo->query("SELECT perfil FROM usuarios WHERE email='ana@teste.local'")->fetchColumn() === 'membro', 'convidado entra como membro');
// convite revogado e convite vencido
$b->enviar('admin', 'admin/convites', ['para_quem' => 'Revogar']); $b->ir('admin'); preg_match('#/convite/([a-f0-9]{48})#', $b->corpo, $m); $t2 = $m[1];
$id2 = (int) $pdo->query('SELECT MAX(id) FROM convites')->fetchColumn();
$b->enviar('admin', 'admin/convites/revogar', ['id' => $id2]);
ok($novo()->ir("convite/$t2")->status === 404, 'convite cancelado não abre');
$b->enviar('admin', 'admin/convites', []); $b->ir('admin'); preg_match('#/convite/([a-f0-9]{48})#', $b->corpo, $m); $t3 = $m[1];
$pdo->exec('UPDATE convites SET expira_em = NOW() - INTERVAL 1 MINUTE ORDER BY id DESC LIMIT 1');
ok($novo()->ir("convite/$t3")->status === 404, 'convite vencido não abre');

echo "Perfis\n";
ok($c->ir('admin')->status === 403, 'membro não vê a administração');
$idAna = (int) $pdo->query("SELECT id FROM usuarios WHERE email='ana@teste.local'")->fetchColumn();
ok($c->enviar('conta', 'admin/usuarios', ['id' => 1, 'acao' => 'desativar'])->status === 403, 'membro não desativa ninguém');
ok($c->enviar('conta', 'admin/convites', [])->status === 403, 'membro não cria convite');
$b->enviar('admin', 'admin/usuarios', ['id' => 1, 'acao' => 'desativar']);
ok((int) $pdo->query('SELECT ativo FROM usuarios WHERE id=1')->fetchColumn() === 1, 'administrador não desativa a si mesmo');

echo "Sessões\n";
$c2 = $novo(); $c2->entrar('ana@teste.local', $SENHA);
ok($c2->ir('')->status === 200, 'segundo aparelho da Ana entra');
$c->enviar('conta', 'conta/sair-de-todos', []);
ok($c->ir('')->status === 200, 'quem pediu continua logado');
ok($c2->ir('')->status === 303, 'o outro aparelho é desconectado');
$c2->entrar('ana@teste.local', $SENHA);
$c->enviar('conta', 'conta/senha', ['senha_atual' => 'errada-errada', 'senha' => 'Outra-Senha-456', 'senha2' => 'Outra-Senha-456']);
ok($novo()->entrar('ana@teste.local', $SENHA)->status === 303, 'troca de senha exige a senha atual');
$c->enviar('conta', 'conta/senha', ['senha_atual' => $SENHA, 'senha' => 'Outra-Senha-456', 'senha2' => 'Outra-Senha-456']);
ok($c2->ir('')->status === 303, 'trocar a senha desconecta os outros aparelhos');
ok($novo()->entrar('ana@teste.local', $SENHA)->status === 401, 'senha antiga deixa de valer');
ok($novo()->entrar('ana@teste.local', 'Outra-Senha-456')->status === 303, 'senha nova vale');
$b->enviar('admin', 'admin/usuarios', ['id' => $idAna, 'acao' => 'desativar']);
ok($c->ir('')->status === 303, 'conta desativada perde a sessão na hora');
ok($novo()->entrar('ana@teste.local', 'Outra-Senha-456')->status === 401, 'conta desativada não entra');
$b->enviar('admin', 'admin/usuarios', ['id' => $idAna, 'acao' => 'ativar']);
$d = $novo(); $d->entrar('ana@teste.local', 'Outra-Senha-456');
$d->enviar('conta', 'sair', []);
ok($d->ir('')->status === 303, 'sair encerra a sessão');
// sessão ociosa: envelhece o arquivo de sessão do aparelho
$e = $novo(); $e->entrar('ana@teste.local', 'Outra-Senha-456');
$n = 0;
foreach (glob(__DIR__ . '/../febrosh/storage/sessions/sess_*') ?: [] as $arq) {
    $s = (string) @file_get_contents($arq);
    if ($s !== '' && str_contains($s, 'usuario_id|i:' . $idAna . ';')) { file_put_contents($arq, preg_replace('/visto_em\|i:\d+;/', 'visto_em|i:1000;', $s)); $n++; }
}
ok($n > 0 && $e->ir('')->status === 303, 'sessão ociosa por tempo demais expira');

echo "Limite de tentativas\n";
$pdo->exec('TRUNCATE login_tentativas');
$f = $novo();
for ($i = 0; $i < 5; $i++) { $f->entrar('ana@teste.local', 'chute-numero-' . $i); }
ok($f->entrar('ana@teste.local', 'Outra-Senha-456')->status === 401 && str_contains($f->corpo, 'Muitas tentativas'), 'após 5 erros, bloqueia até a senha certa');
ok($novo()->entrar('admin@teste.local', $SENHA)->status === 303, 'bloqueio de uma conta não trava as outras');
$pdo->exec('UPDATE login_tentativas SET criado_em = NOW() - INTERVAL 16 MINUTE');
ok($novo()->entrar('ana@teste.local', 'Outra-Senha-456')->status === 303, 'bloqueio acaba depois de 15 minutos');
$pdo->exec('TRUNCATE login_tentativas');
for ($i = 0; $i < 20; $i++) { $f->entrar("x$i@teste.local", 'chute-qualquer-00'); }
ok(str_contains($novo()->entrar('admin@teste.local', $SENHA)->corpo, 'Muitas tentativas'), 'após 20 erros do mesmo endereço, bloqueia o endereço');
$pdo->exec('TRUNCATE login_tentativas');

echo "Auditoria\n";
$acoes = $pdo->query('SELECT DISTINCT acao FROM auditoria')->fetchAll(PDO::FETCH_COLUMN);
foreach (['instalacao_concluida', 'login', 'login_falhou', 'login_bloqueado', 'convite_criado', 'cadastro_por_convite', 'usuario_desativar', 'senha_trocada', 'saiu_de_todos', 'logout'] as $acao) {
    ok(in_array($acao, $acoes, true), "registra $acao");
}
$tudo = implode(' ', $pdo->query('SELECT CONCAT(acao, detalhe) FROM auditoria')->fetchAll(PDO::FETCH_COLUMN));
ok(!str_contains($tudo, $SENHA) && !str_contains($tudo, 'Outra-Senha') && !str_contains($tudo, $token), 'auditoria sem senha nem token');

echo "\n$total verificações, $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
