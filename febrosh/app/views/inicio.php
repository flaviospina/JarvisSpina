<?php
// app/views/inicio.php
$hora = (int) date('G');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
?>
<section class="cartao">
    <h1><?= e($saudacao) ?>, <?= e($usuario['nome']) ?>.</h1>
    <p>Seu acesso está funcionando.</p>
    <p class="nota">A conversa com o Febrosh chega na próxima fase. Por enquanto, esta área confirma o login, os convites e os perfis.</p>
</section>
