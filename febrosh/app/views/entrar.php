<?php // app/views/entrar.php ?>
<section class="cartao estreito">
    <h1>Entrar</h1>
    <?php if ($erro): ?><p class="aviso aviso-erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('entrar')) ?>">
        <?= csrf_campo() ?>
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
        <label for="senha">Senha</label>
        <input id="senha" name="senha" type="password" autocomplete="current-password" required>
        <button type="submit">Entrar</button>
    </form>
    <p class="nota">O acesso é só por convite. Para entrar na família Febrosh, peça um link ao administrador.</p>
</section>
