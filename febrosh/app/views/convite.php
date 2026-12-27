<?php // app/views/convite.php ?>
<section class="cartao estreito">
    <h1>Bem-vindo ao Febrosh</h1>
    <p>Você foi convidado para usar o assistente da família. Crie o seu acesso.</p>
    <?php if ($erro): ?><p class="aviso aviso-erro" role="alert"><?= e($erro) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('convite/' . $token)) ?>">
        <?= csrf_campo() ?>
        <?php require __DIR__ . '/_cadastro_campos.php'; ?>
        <button type="submit">Criar meu acesso</button>
    </form>
    <p class="nota">Guardamos só o seu nome, o e-mail e a senha embaralhada, para identificar você no Febrosh. Para apagar sua conta, fale com o administrador.</p>
</section>
