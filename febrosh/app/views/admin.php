<?php // app/views/admin.php ?>
<h1>Administração</h1>

<section class="cartao">
    <h2>Convidar alguém</h2>
    <?php if ($linkNovo): ?>
    <div class="aviso aviso-ok" role="status">
        <p>Convite criado. Envie este link à pessoa. Ele aparece só agora e vale por <?= CONVITE_VALIDADE_DIAS ?> dias, para um único cadastro.</p>
        <input class="link-convite" type="text" readonly value="<?= e($linkNovo) ?>" aria-label="Link do convite">
    </div>
    <?php endif; ?>
    <form class="em-linha" method="post" action="<?= e(url('admin/convites')) ?>">
        <?= csrf_campo() ?>
        <label for="para_quem">Para quem é (opcional)</label>
        <input id="para_quem" name="para_quem" type="text" maxlength="80">
        <button type="submit">Gerar link de convite</button>
    </form>
    <?php if ($convites): ?>
    <h3>Convites em aberto</h3>
    <div class="rolagem"><table>
        <thead><tr><th>Para</th><th>Criado em</th><th>Vale até</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($convites as $c): ?>
        <tr>
            <td><?= e($c['para_quem'] ?: '—') ?></td>
            <td><?= e(data_br($c['criado_em'])) ?></td>
            <td><?= e(data_br($c['expira_em'])) ?></td>
            <td><form method="post" action="<?= e(url('admin/convites/revogar')) ?>">
                <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="botao-secundario" type="submit">Cancelar</button>
            </form></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>

<section class="cartao">
    <h2>Pessoas</h2>
    <div class="rolagem"><table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th>Último acesso</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $p): $eu = (int) $p['id'] === (int) $usuario['id']; ?>
        <tr>
            <td><?= e($p['nome']) ?><?= $eu ? ' (você)' : '' ?></td>
            <td><?= e($p['email']) ?></td>
            <td><?= $p['perfil'] === 'admin' ? 'Administrador' : 'Membro' ?></td>
            <td><?= (int) $p['ativo'] === 1 ? 'Ativo' : 'Desativado' ?></td>
            <td><?= e(data_br($p['ultimo_login_em'])) ?></td>
            <td>
            <?php if (!$eu): ?>
                <form class="acoes" method="post" action="<?= e(url('admin/usuarios')) ?>">
                    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <?php if ((int) $p['ativo'] === 1): ?>
                    <button class="botao-secundario" name="acao" value="desativar" type="submit">Desativar</button>
                    <?php else: ?>
                    <button class="botao-secundario" name="acao" value="ativar" type="submit">Reativar</button>
                    <?php endif; ?>
                    <?php if ($p['perfil'] === 'admin'): ?>
                    <button class="botao-secundario" name="acao" value="tornar_membro" type="submit">Tornar membro</button>
                    <?php else: ?>
                    <button class="botao-secundario" name="acao" value="tornar_admin" type="submit">Tornar administrador</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<section class="cartao">
    <h2>Últimas ações</h2>
    <div class="rolagem"><table>
        <thead><tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Detalhe</th></tr></thead>
        <tbody>
        <?php foreach ($historico as $h): ?>
        <tr><td><?= e(data_br($h['criado_em'])) ?></td><td><?= e($h['nome'] ?? '—') ?></td><td><?= e($h['acao']) ?></td><td><?= e($h['detalhe']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
