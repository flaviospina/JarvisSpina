<?php
// app/views/layout.php — moldura comum a todas as telas
declare(strict_types=1);
$logado = Auth::usuario();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($titulo ?? 'Febrosh') ?> · Febrosh</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<header class="topo">
    <a class="marca" href="<?= e(url('')) ?>"><span class="marca-nucleo" aria-hidden="true"></span>Febrosh</a>
    <?php if ($logado): ?>
    <nav aria-label="Principal">
        <a href="<?= e(url('')) ?>">Início</a>
        <a href="<?= e(url('conta')) ?>">Minha conta</a>
        <?php if ($logado['perfil'] === 'admin'): ?><a href="<?= e(url('admin')) ?>">Administração</a><?php endif; ?>
        <form method="post" action="<?= e(url('sair')) ?>">
            <?= csrf_campo() ?>
            <button class="botao-texto" type="submit">Sair</button>
        </form>
    </nav>
    <?php endif; ?>
</header>
<main>
    <?php foreach (flash_ler() as $aviso): ?>
    <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['mensagem']) ?></p>
    <?php endforeach; ?>
    <?php require $arquivoView; ?>
</main>
</body>
</html>
