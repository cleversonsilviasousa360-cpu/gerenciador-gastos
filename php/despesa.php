<?php
// CRUD de despesas.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();
// Só continua se tiver alguém logado
$usuarioId = exigirLogin();
$banco = conexao();

$formas = [
    'dinheiro' => 'Dinheiro',
    'pix'      => 'Pix',
    'debito'   => 'Cartão de débito',
    'credito'  => 'Cartão de crédito',
];

// LISTAR (SELECT)
if (acao() === 'listar') {
    $sql = $banco->prepare(
        'SELECT d.*, c.apelido AS conta_nome, cat.nome AS categoria_nome
           FROM despesas d
           JOIN contas c       ON c.id = d.conta_id
           JOIN categorias cat ON cat.id = d.categoria_id
          WHERE d.usuario_id = ?
          ORDER BY d.data DESC, d.id DESC'
    );
    $sql->execute([$usuarioId]);
    $linhas = $sql->fetchAll();

    foreach ($linhas as &$linha) {
        $linha['data_br'] = dataBr($linha['data']);
        $linha['valor_br'] = moeda((float) $linha['valor']);
        $linha['forma_nome'] = $formas[$linha['forma_pagamento']]
            . ($linha['parcelas'] > 1 ? " ({$linha['parcelas']}x)" : '');
    }
    responderLista($linhas);
}

// EXCLUIR (DELETE)
if (acao() === 'excluir') {
    excluirRegistro('despesas', idRecebido(), $usuarioId);
}

// SALVAR: valida os campos
$id             = idRecebido();
$descricao      = campo('descricao');
$valor          = campo('valor');
$data           = campo('data');
$contaId        = (int) campo('conta_id');
$categoriaId    = (int) campo('categoria_id');
$formaPagamento = campo('forma_pagamento');
$parcelas       = campo('parcelas');

$erros = [];

if (tamanho($descricao) < 3) {
    $erros[] = 'Descreva a despesa (mínimo de 3 letras).';
}

if (!is_numeric($valor) || (float) $valor <= 0) {
    $erros[] = 'O valor deve ser maior que zero.';
}

if (!dataValida($data)) {
    $erros[] = 'Informe uma data válida.';
} elseif (new DateTime($data) > new DateTime('today')) {
    $erros[] = 'A data da despesa não pode estar no futuro.';
}

$sql = $banco->prepare('SELECT apelido FROM contas WHERE id = ? AND usuario_id = ?');
$sql->execute([$contaId, $usuarioId]);
$conta = $sql->fetch();
if (!$conta) {
    $erros[] = 'Selecione a conta.';
}

$sql = $banco->prepare("SELECT nome, limite_mensal FROM categorias WHERE id = ? AND usuario_id = ? AND tipo = 'despesa'");
$sql->execute([$categoriaId, $usuarioId]);
$categoria = $sql->fetch();
if (!$categoria) {
    $erros[] = 'Selecione uma categoria de despesa.';
}

if (!array_key_exists($formaPagamento, $formas)) {
    $erros[] = 'Selecione a forma de pagamento.';
}

if ($parcelas === '') {
    $parcelas = '1';
}
if (!preg_match('/^[0-9]+$/', $parcelas) || (int) $parcelas < 1 || (int) $parcelas > 24) {
    $erros[] = 'O número de parcelas deve ser um inteiro entre 1 e 24.';
} elseif ((int) $parcelas > 1 && $formaPagamento !== 'credito') {
    $erros[] = 'Só é possível parcelar no cartão de crédito.';
}

if (count($erros) > 0) {
    responderErro($erros);
}

$valor = (float) $valor;
$parcelas = (int) $parcelas;
$dados = [$contaId, $categoriaId, $descricao, $valor, $data, $formaPagamento, $parcelas];

// id vazio = INSERT (novo) | id preenchido = UPDATE (edição)
if ($id === 0) {
    $sql = $banco->prepare(
        'INSERT INTO despesas (conta_id, categoria_id, descricao, valor, data, forma_pagamento, parcelas, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $sql->execute([...$dados, $usuarioId]);
    $mensagem = 'registrada';
} else {
    $sql = $banco->prepare(
        'UPDATE despesas SET conta_id = ?, categoria_id = ?, descricao = ?, valor = ?, data = ?,
                forma_pagamento = ?, parcelas = ?
          WHERE id = ? AND usuario_id = ?'
    );
    $sql->execute([...$dados, $id, $usuarioId]);
    $mensagem = 'alterada';
}

$detalhes = [
    'Categoria: ' . $categoria['nome'],
    'Conta: ' . $conta['apelido'],
    'Data: ' . dataBr($data),
    'Pagamento: ' . $formas[$formaPagamento],
    'Valor total: ' . moeda($valor),
];

if ($parcelas > 1) {
    $valorParcela = round($valor / $parcelas, 2);
    $ultima = (new DateTime($data))->modify('first day of this month')
                                   ->modify('+' . ($parcelas - 1) . ' months');
    $detalhes[] = "Parcelado em {$parcelas}x de " . moeda($valorParcela);
    $detalhes[] = 'Última parcela em: ' . $ultima->format('m/Y');
} else {
    $detalhes[] = 'Pagamento à vista.';
}

$sql = $banco->prepare(
    "SELECT COALESCE(SUM(valor), 0) FROM despesas
      WHERE usuario_id = ? AND categoria_id = ? AND DATE_FORMAT(data, '%Y-%m') = ?"
);
$sql->execute([$usuarioId, $categoriaId, substr($data, 0, 7)]);
$gastoMes = (float) $sql->fetchColumn();
$limite = (float) $categoria['limite_mensal'];

$detalhes[] = 'Gasto do mês em ' . $categoria['nome'] . ': ' . moeda($gastoMes) . ' de ' . moeda($limite);
if ($limite > 0 && $gastoMes > $limite) {
    $detalhes[] = 'Atenção: você passou o limite desta categoria em ' . moeda($gastoMes - $limite) . '!';
}

responderSucesso("Despesa \"$descricao\" $mensagem com sucesso!", $detalhes);
