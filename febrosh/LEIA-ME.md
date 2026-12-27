# Febrosh — instalação na HostGator (Fase 1)

Assistente da família, publicado em `https://itthrive.com.br/febrosh`.
Esta fase entrega o login por convite, os perfis (administrador e membro) e o histórico de ações.

Requisitos: PHP 8.2 ou mais novo e MySQL. Tudo é feito pelo cPanel, sem terminal.

## Como publicar

1. **Banco de dados.** No cPanel, abra *Bancos de dados MySQL*. Crie um banco, crie um usuário com senha forte e associe o usuário ao banco com *Todos os privilégios*. Anote os três nomes.
2. **Tabelas.** Abra o *phpMyAdmin*, selecione o banco criado, clique em *Importar* e envie o arquivo `sql/schema.sql`.
3. **Arquivos.** No *Gerenciador de arquivos*, entre em `public_html`, crie a pasta `febrosh`, envie o arquivo `.zip` para dentro dela e use *Extrair*. Ative *Mostrar arquivos ocultos* nas configurações do gerenciador, para ver `.htaccess` e `.env`.
4. **Configuração.** Dentro de `febrosh`, copie `.env.example` para `.env` e edite:
   - `DB_NAME`, `DB_USER` e `DB_PASS` com os dados do passo 1;
   - `SETUP_KEY` com um texto longo inventado por você (16 caracteres ou mais).
5. **Versão do PHP.** Em *MultiPHP Manager*, confirme que o domínio usa PHP 8.2 ou mais novo.
6. **Administrador.** Acesse `https://itthrive.com.br/febrosh/instalar`, informe a `SETUP_KEY` e crie a sua conta.
7. **Fechar a instalação.** Edite o `.env` de novo e apague a linha `SETUP_KEY`. A tela de instalação já fica fechada depois do primeiro usuário; apagar a chave é uma segunda trava.

## Como conferir

- `https://itthrive.com.br/febrosh/.env` deve responder **403 Proibido**. Se mostrar o conteúdo, apague o `.env` e me avise antes de continuar.
- `https://itthrive.com.br/febrosh/app/config.php` também deve responder 403.
- Em *Administração*, gere um convite, abra o link em outro aparelho e faça um cadastro.

## Uso

- **Convidar:** *Administração → Gerar link de convite*. O link aparece uma única vez, vale 7 dias e serve para um cadastro.
- **Desativar alguém:** *Administração → Pessoas → Desativar*. A pessoa é desconectada na hora.
- **Perdeu o celular:** *Minha conta → Sair de todos os outros aparelhos*.
- **Esqueceu a senha:** nesta fase não há recuperação por e-mail. O administrador desativa a conta antiga e envia um novo convite.

## Regras de acesso

- Senha com 10 caracteres ou mais, gravada só como hash.
- Cinco erros de senha para o mesmo e-mail bloqueiam o login por 15 minutos; vinte erros do mesmo endereço bloqueiam o endereço.
- A sessão expira após 7 dias sem uso ou 30 dias depois do login.

## Dados pessoais

O sistema guarda nome, e-mail, senha em hash, data do último acesso e o histórico de ações com o endereço IP. Nada é enviado a serviços externos nesta fase. Para apagar os dados de alguém, fale com o administrador.

## Pastas

| Pasta | Conteúdo |
|---|---|
| `app/` | código do sistema (acesso direto negado) |
| `assets/` | estilos |
| `sql/` | `schema.sql` |
| `logs/` | `php-error.log`, para diagnóstico |
| `storage/sessions/` | sessões de login |
