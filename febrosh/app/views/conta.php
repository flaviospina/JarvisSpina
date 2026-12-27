<?php // app/views/conta.php ?>
<section class="cartao estreito">
    <h1>Minha conta</h1>
    <dl>
        <dt>Nome</dt><dd><?= e($usuario['nome']) ?></dd>
        <dt>E-mail</dt><dd><?= e($usuario['email']) ?></dd>
        <dt>Perfil</dt><dd><?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Membro' ?></dd>
    </dl>
</section>
<section class="cartao estreito">
    <h2>Trocar a senha</h2>
    <form method="post" action="<?= e(url('conta/senha')) ?>">
        <?= csrf_campo() ?>
        <label for="senha_atual">Senha atual</label>
        <input id="senha_atual" name="senha_atual" type="password" autocomplete="current-password" required>
        <label for="senha">Nova senha (mínimo de <?= SENHA_MINIMA ?> caracteres)</label>
        <input id="senha" name="senha" type="password" autocomplete="new-password" required minlength="<?= SENHA_MINIMA ?>">
        <label for="senha2">Repita a nova senha</label>
        <input id="senha2" name="senha2" type="password" autocomplete="new-password" required minlength="<?= SENHA_MINIMA ?>">
        <button type="submit">Trocar a senha</button>
    </form>
</section>
<section class="cartao estreito">
    <h2>Aparelhos</h2>
    <p>Se perdeu um celular ou entrou em um computador de outra pessoa, desconecte todos os outros aparelhos.</p>
    <form method="post" action="<?= e(url('conta/sair-de-todos')) ?>">
        <?= csrf_campo() ?>
        <button class="botao-secundario" type="submit">Sair de todos os outros aparelhos</button>
    </form>
</section>
