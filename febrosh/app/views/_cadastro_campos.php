<?php // app/views/_cadastro_campos.php — campos comuns à instalação e ao convite ?>
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" autocomplete="name" required maxlength="80" value="<?= e($nome ?? '') ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required maxlength="150" value="<?= e($email ?? '') ?>">
        <label for="senha">Senha (mínimo de <?= SENHA_MINIMA ?> caracteres)</label>
        <input id="senha" name="senha" type="password" autocomplete="new-password" required minlength="<?= SENHA_MINIMA ?>">
        <label for="senha2">Repita a senha</label>
        <input id="senha2" name="senha2" type="password" autocomplete="new-password" required minlength="<?= SENHA_MINIMA ?>">
