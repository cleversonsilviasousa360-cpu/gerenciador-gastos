# MeuBolso – Gerenciador de Gastos

Trabalho do Momento II da disciplina **Tecnologias para Internet II** (HTML → JS → PHP + banco de dados).

Sistema administrativo simples para controle de finanças pessoais. Nesta etapa todas as telas
gravam e leem do **banco de dados MySQL**, cada cadastro tem **CRUD completo** (cadastrar, listar,
alterar e excluir) e o acesso exige **login** com usuários da tabela `usuarios`, guardados na **sessão** do PHP.

## Instalação

1. Execute o script **`banco.sql`** no MySQL/MariaDB (phpMyAdmin > Importar). Ele cria o banco `meubolso`,
   as tabelas e os dados iniciais.
2. Descompacte a pasta do sistema em **qualquer diretório dentro do `htdocs`**.
3. Acesse `http://localhost/<pasta-escolhida>/login.html`.
   - Usuário inicial: **admin@meubolso.com** / senha **Admin123**
4. Se o MySQL tiver usuário/senha diferentes de `root` sem senha, ajuste `php/conexao.php`.

Todos os links e caminhos são **relativos** (nenhum usa o nome da pasta do htdocs), por isso o sistema
funciona em qualquer diretório.

## Autenticação e sessão

- `login.html` envia e-mail e senha para `php/login.php`, que busca o usuário no banco e confere a senha
  com `password_verify` (a senha é guardada como hash com `password_hash`).
- Se estiver correto, o usuário é guardado em `$_SESSION['usuario']` (id, nome e e-mail).
- **Todo** arquivo PHP de cadastro chama `exigirLogin()`: sem sessão, responde 401.
- Ao abrir qualquer página, o JavaScript consulta `php/sessao.php`; sem login, redireciona para `login.html`.
- O menu mostra "Olá, Fulano" e o link **Sair** (`php/logout.php` destrói a sessão).
- Contas, categorias, despesas e metas pertencem ao usuário logado (`usuario_id`): cada um só vê e altera os seus.


## Estrutura de pastas

```
gerenciador-gastos/
├── banco.sql             (script de criação do banco)
├── index.html            
├── login.html
├── css/style.css         
├── js/requisicao.js      
├── paginas/              
│   ├── usuarios.html
│   ├── contas.html
│   ├── categorias.html
│   ├── despesas.html
│   └── metas.html
└── php/                  
    ├── conexao.php       (conexão PDO com o MySQL)
    ├── funcoes.php       (funções comuns + sessão + exigirLogin)
    ├── login.php / logout.php / sessao.php
    ├── usuario.php
    ├── conta.php
    ├── categoria.php
    ├── despesa.php
    └── meta.php
```

## Como funciona uma requisição

1. O usuário preenche o formulário e clica em **Cadastrar** (ou **Editar** numa linha da tabela,
   que coloca os dados no formulário com o `id` num campo escondido).
2. O `js/requisicao.js` impede o envio padrão do HTML, junta os campos com `FormData`, acrescenta
   `acao=salvar` e envia com `fetch` para o PHP indicado no `action` do formulário.
3. O PHP verifica a sessão, valida, e faz `INSERT` (sem id) ou `UPDATE` (com id) usando PDO com
   *prepared statements* (protege contra SQL Injection). Responde um JSON:
   - sucesso: `{ "sucesso": true, "mensagem": "...", "detalhes": [...] }`
   - erro: `{ "sucesso": false, "erros": [...] }` (código HTTP 422)
4. O JavaScript mostra a mensagem e recarrega a tabela (`acao=listar`, que faz `SELECT`).
5. O botão **Excluir** pede confirmação e envia `acao=excluir` com o id (`DELETE`).

## Formulários e lógica adicional

| Formulário | Campos | Lógica adicional no servidor |
|---|---|---|
| Usuário | nome, e-mail, data de nascimento, renda mensal, senha, confirmar senha | E-mail não pode repetir; na alteração a senha é opcional; calcula a idade e exige 18 anos ou mais; valida a força da senha; sugere orçamento pela regra 50/30/20 |
| Conta | apelido, tipo, banco, agência, número, saldo inicial | Para "carteira" não exige banco/agência/número; valida o formato da agência (4 dígitos) e da conta (12345-6); avisa se o saldo começa negativo |
| Categoria | nome, tipo, limite mensal, cor, descrição | Gera um código automático sem acentos (ex.: ALIMENTACAO-FORA); limite obrigatório só para despesas; mostra o limite por semana |
| Despesa | descrição, valor, data, categoria, conta, forma de pagamento, parcelas | Não aceita data futura; só permite parcelar no crédito (1 a 24x); calcula o valor da parcela e o mês da última parcela; compara o gasto do mês com o limite da categoria |
| Meta | objetivo, valor alvo, valor atual, data limite, prioridade | Calcula o % já atingido, os meses restantes e quanto guardar por mês |

## Banco de dados (5 tabelas)

| Tabela | Principais colunas | Relacionamentos |
|---|---|---|
| `usuarios` | id, nome, email (único), data_nascimento, renda_mensal, senha_hash | — |
| `contas` | id, usuario_id, apelido, tipo, banco, agencia, numero, saldo_inicial | usuário 1:N contas |
| `categorias` | id, usuario_id, codigo, nome, tipo, limite_mensal, cor, descricao | usuário 1:N categorias |
| `despesas` | id, usuario_id, conta_id, categoria_id, descricao, valor, data, forma_pagamento, parcelas | ligada a usuário, conta e categoria |
| `metas` | id, usuario_id, titulo, valor_alvo, valor_atual, data_limite, prioridade | usuário 1:N metas |

- Excluir um usuário apaga em cascata os dados dele (`ON DELETE CASCADE`).
- Conta ou categoria que já tem despesa **não** pode ser excluída (`ON DELETE RESTRICT`); o sistema avisa.
- Na tela de despesas, as listas de **categorias** e **contas** agora vêm do banco, e o sistema avisa
  quando o gasto do mês ultrapassa o limite da categoria.
