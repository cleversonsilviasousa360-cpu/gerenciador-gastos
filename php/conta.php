<?php
// CRUD de contas.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();
// Só continua se tiver alguém logado
$usuarioId = exigirLogin();
$banco = conexao();

$nomesTipos = [
    'corrente'     => 'Conta corrente',
    'poupanca'     => 'Poupança',
    'investimento' => 'Investimento',
    'carteira'     => 'Carteira',
];

// LISTAR (SELECT)
if (acao() === 'listar') {
    $sql = $banco->prepare('SELECT * FROM contas WHERE usuario_id = ? ORDER BY apelido');
    $sql->execute([$usuarioId]);
    $linhas = $sql->fetchAll();

    foreach ($linhas as &$linha) {
        $linha['tipo_nome'] = $nomesTipos[$linha['tipo']];
        $linha['saldo_br'] = moeda((float) $linha['saldo_inicial']);
    }
    responderLista($linhas);
}

// EXCLUIR (DELETE)
if (acao() === 'excluir') {
    excluirRegistro('contas', idRecebido(), $usuarioId,
        'Esta conta possui despesas registradas. Exclua ou altere as despesas antes.');
}

// SALVAR: valida os campos
$id      = idRecebido();
$apelido = campo('apelido');
$tipo    = campo('tipo');
$nomeBanco = campo('banco');
$agencia = campo('agencia');
$numero  = campo('numero');
$saldo   = campo('saldo_inicial');

$erros = [];

if ($apelido === '') {
    $erros[] = 'Informe um apelido para a conta.';
}

if (!array_key_exists($tipo, $nomesTipos)) {
    $erros[] = 'Selecione um tipo de conta válido.';
}

if (!is_numeric($saldo)) {
    $erros[] = 'O saldo inicial deve ser um número (pode ser negativo).';
}

if ($tipo === 'carteira') {
    $nomeBanco = 'Dinheiro em espécie';
    $agencia = '-';
    $numero = '-';
} else {
    if ($nomeBanco === '') {
        $erros[] = 'Informe o banco ou a instituição.';
    }
    if (!preg_match('/^[0-9]{4}$/', $agencia)) {
        $erros[] = 'A agência deve ter exatamente 4 números.';
    }
    if (!preg_match('/^[0-9]{3,12}-[0-9Xx]$/', $numero)) {
        $erros[] = 'O número da conta deve estar no formato 12345-6.';
    }
}

if (count($erros) > 0) {
    responderErro($erros);
}

$saldo = (float) $saldo;
$dados = [$apelido, $tipo, $nomeBanco, $agencia, $numero, $saldo];

// id vazio = INSERT (novo) | id preenchido = UPDATE (edição)
if ($id === 0) {
    $sql = $banco->prepare(
        'INSERT INTO contas (apelido, tipo, banco, agencia, numero, saldo_inicial, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $sql->execute([...$dados, $usuarioId]);
    $mensagem = 'cadastrada';
} else {
    $sql = $banco->prepare(
        'UPDATE contas SET apelido = ?, tipo = ?, banco = ?, agencia = ?, numero = ?, saldo_inicial = ?
         WHERE id = ? AND usuario_id = ?'
    );
    $sql->execute([...$dados, $id, $usuarioId]);
    $mensagem = 'alterada';
}

$detalhes = [
    'Tipo: ' . $nomesTipos[$tipo],
    "Instituição: $nomeBanco",
    "Agência / conta: $agencia / $numero",
    'Saldo inicial: ' . moeda($saldo),
];

if ($saldo < 0) {
    $detalhes[] = 'Atenção: esta conta começa no negativo. Priorize quitar esse valor.';
} elseif ($saldo == 0) {
    $detalhes[] = 'A conta começa zerada.';
}

responderSucesso("Conta \"$apelido\" $mensagem com sucesso!", $detalhes);
