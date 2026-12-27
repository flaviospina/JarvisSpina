<?php // app/views/instalar.php ?>
<section class="cartao estreito">
    <h1>Instalação do Febrosh</h1>
    <p>Crie a conta do administrador. Esta tela funciona uma única vez.</p>
    <?php if ($erro): ?><p class="aviso aviso-erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('instalar')) ?>">
        <?= csrf_campo() ?>
        <label for="chave">Chave de instalação (a SETUP_KEY do arquivo .env)</label>
        <input id="chave" name="chave" type="password" autocomplete="off" required>
        <?php $nome = post('nome'); $email = post('email'); require __DIR__ . '/_cadastro_campos.php'; ?>
        <button type="submit">Criar administrador</button>
    </form>
</section>
