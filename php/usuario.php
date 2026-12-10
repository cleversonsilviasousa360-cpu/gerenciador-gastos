<?php
// CRUD de usuários.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();
// Só continua se tiver alguém logado
$usuarioLogado = exigirLogin();
$banco = conexao();

// LISTAR (SELECT)
if (acao() === 'listar') {
    $linhas = $banco->query(
        'SELECT id, nome, email, data_nascimento, renda_mensal FROM usuarios ORDER BY nome'
    )->fetchAll();

    foreach ($linhas as &$linha) {
        $linha['data_nascimento_br'] = dataBr($linha['data_nascimento']);
        $linha['renda_br'] = moeda((float) $linha['renda_mensal']);
    }
    responderLista($linhas);
}

// EXCLUIR (DELETE)
if (acao() === 'excluir') {
    // SALVAR: valida os campos
    $id = idRecebido();
    if ($id === $usuarioLogado) {
        responderErro(['Você não pode excluir o usuário que está logado.']);
    }
    $sql = $banco->prepare('DELETE FROM usuarios WHERE id = ?');
    $sql->execute([$id]);
    if ($sql->rowCount() === 0) {
        responderErro(['Usuário não encontrado.']);
    }
    responderSucesso('Usuário excluído com sucesso! (as contas, categorias, despesas e metas dele também foram apagadas)');
}

$id              = idRecebido();
$nome            = campo('nome');
$email           = strtolower(campo('email'));
$dataNascimento  = campo('data_nascimento');
$renda           = campo('renda_mensal');
$time            = campo('time');
$senha           = $_POST['senha'] ?? '';
$confirmarSenha  = $_POST['confirmar_senha'] ?? '';

$erros = [];

if (tamanho($nome) < 3) {
    $erros[] = 'Informe o nome completo (mínimo de 3 letras).';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um e-mail válido.';
} else {
    $sql = $banco->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?');
    $sql->execute([$email, $id]);
    if ($sql->fetchColumn() > 0) {
        $erros[] = 'Já existe um usuário com este e-mail.';
    }
}

if (!dataValida($dataNascimento)) {
    $erros[] = 'Informe uma data de nascimento válida.';
}

if (!is_numeric($renda) || (float) $renda < 0) {
    $erros[] = 'A renda mensal deve ser um número maior ou igual a zero.';
}

$trocarSenha = ($id === 0 || $senha !== '');
if ($trocarSenha) {
    if (strlen($senha) < 8 || !preg_match('/[0-9]/', $senha) || !preg_match('/[A-Za-z]/', $senha)) {
        $erros[] = 'A senha deve ter pelo menos 8 caracteres, com letras e números.';
    }
    if ($senha !== $confirmarSenha) {
        $erros[] = 'A confirmação de senha não confere.';
    }
}

if (dataValida($dataNascimento)) {
    $nascimento = new DateTime($dataNascimento);
    $hoje = new DateTime('today');

    if ($nascimento > $hoje) {
        $erros[] = 'A data de nascimento não pode estar no futuro.';
    } else {
        $idade = $nascimento->diff($hoje)->y;
        if ($idade < 18) {
            $erros[] = "É preciso ter 18 anos ou mais para se cadastrar (idade informada: $idade anos).";
        }
    }
}

if (count($erros) > 0) {
    responderErro($erros);
}

$renda = (float) $renda;

// id vazio = INSERT (novo) | id preenchido = UPDATE (edição)
if ($id === 0) {
    $sql = $banco->prepare(
        'INSERT INTO usuarios (nome, email, data_nascimento, renda_mensal, senha_hash)
         VALUES (?, ?, ?, ?, ?)'
    );
    $sql->execute([$nome, $email, $dataNascimento, $renda, password_hash($senha, PASSWORD_DEFAULT)]);

    // Atividade em sala: grava o time do coração com o id do usuário novo
    $novoId = $banco->lastInsertId();
    $sql = $banco->prepare('INSERT INTO time_coracao (time, cod_usuario) VALUES (?, ?)');
    $sql->execute([$time, $novoId]);

    $mensagem = 'cadastrado';
} else {
    $sql = $banco->prepare(
        'UPDATE usuarios SET nome = ?, email = ?, data_nascimento = ?, renda_mensal = ? WHERE id = ?'
    );
    $sql->execute([$nome, $email, $dataNascimento, $renda, $id]);

    if ($trocarSenha) {
        $sql = $banco->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
        $sql->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
    }

    if ($id === $usuarioLogado) {
        $_SESSION['usuario']['nome'] = $nome;
        $_SESSION['usuario']['email'] = $email;
    }
    $mensagem = 'alterado';
}

$primeiroNome = explode(' ', $nome)[0];

responderSucesso("Usuário $primeiroNome $mensagem com sucesso!", [
    "Idade: $idade anos",
    "E-mail: $email",
    'Sugestão de orçamento (regra 50/30/20):',
    '50% para necessidades: ' . moeda($renda * 0.50),
    '30% para desejos: ' . moeda($renda * 0.30),
    '20% para poupança: ' . moeda($renda * 0.20),
]);
