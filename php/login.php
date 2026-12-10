<?php
// Login: confere e-mail e senha, grava o histórico e a sessão.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();

$emailDigitado = campo('email');
$email = strtolower($emailDigitado);
$senha = $_POST['senha'] ?? '';

// Atividade em sala: grava cada tentativa na tabela historico
function registrarHistorico(string $usuario, bool $sucesso): void
{
    $sql = conexao()->prepare(
        "INSERT INTO historico (acao, usuario, sucesso, data) VALUES ('login', ?, ?, NOW())"
    );
    $sql->execute([$usuario, $sucesso ? 1 : 0]);
}

if ($email === '' || $senha === '') {
    registrarHistorico($emailDigitado, false);
    responderErro(['Informe o e-mail e a senha.']);
}

// Busca o usuário pelo e-mail (prepare + ? evita SQL Injection)
$sql = conexao()->prepare('SELECT id, nome, email, senha_hash FROM usuarios WHERE email = ?');
$sql->execute([$email]);
$usuario = $sql->fetch();

// Usuário não existe OU senha não confere com o hash do banco
if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
    registrarHistorico($emailDigitado, false);
    http_response_code(401);
    responderErro(['E-mail ou senha incorretos.']);
}

// Chegou aqui = login certo
registrarHistorico($emailDigitado, true);

session_regenerate_id(true);

// Guarda o usuário logado na sessão (nunca a senha)
$_SESSION['usuario'] = [
    'id'    => (int) $usuario['id'],
    'nome'  => $usuario['nome'],
    'email' => $usuario['email'],
];

responderSucesso('Bem-vindo(a), ' . explode(' ', $usuario['nome'])[0] . '!');
