<?php
// CRUD de categorias.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();
// Só continua se tiver alguém logado
$usuarioId = exigirLogin();
$banco = conexao();

// LISTAR (SELECT)
if (acao() === 'listar') {
    $sql = $banco->prepare('SELECT * FROM categorias WHERE usuario_id = ? ORDER BY tipo, nome');
    $sql->execute([$usuarioId]);
    $linhas = $sql->fetchAll();

    foreach ($linhas as &$linha) {
        $linha['tipo_nome'] = ucfirst($linha['tipo']);
        $linha['limite_br'] = $linha['limite_mensal'] === null ? '-' : moeda((float) $linha['limite_mensal']);
    }
    responderLista($linhas);
}

// EXCLUIR (DELETE)
if (acao() === 'excluir') {
    excluirRegistro('categorias', idRecebido(), $usuarioId,
        'Esta categoria possui despesas registradas. Exclua ou altere as despesas antes.');
}

// SALVAR: valida os campos
$id        = idRecebido();
$nome      = campo('nome');
$tipo      = campo('tipo');
$limite    = campo('limite_mensal');
$cor       = campo('cor');
$descricao = campo('descricao');

$erros = [];

if (tamanho($nome) < 3) {
    $erros[] = 'O nome da categoria deve ter pelo menos 3 letras.';
}

if ($tipo !== 'despesa' && $tipo !== 'receita') {
    $erros[] = 'Selecione se a categoria é de despesa ou de receita.';
}

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
    $erros[] = 'Escolha uma cor válida.';
}

if (tamanho($descricao) < 5) {
    $erros[] = 'Escreva uma descrição curta (mínimo de 5 caracteres).';
}

if ($tipo === 'despesa' && (!is_numeric($limite) || (float) $limite <= 0)) {
    $erros[] = 'Para categorias de despesa, informe um limite mensal maior que zero.';
}

$codigo = trim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', tirarAcentos($nome))), '-');

$sql = $banco->prepare('SELECT COUNT(*) FROM categorias WHERE usuario_id = ? AND codigo = ? AND id <> ?');
$sql->execute([$usuarioId, $codigo, $id]);
if ($sql->fetchColumn() > 0) {
    $erros[] = "Já existe uma categoria com o nome \"$nome\".";
}

if (count($erros) > 0) {
    responderErro($erros);
}

$limiteBanco = $tipo === 'despesa' ? (float) $limite : null;
$cor = strtoupper($cor);
$dados = [$codigo, $nome, $tipo, $limiteBanco, $cor, $descricao];

// id vazio = INSERT (novo) | id preenchido = UPDATE (edição)
if ($id === 0) {
    $sql = $banco->prepare(
        'INSERT INTO categorias (codigo, nome, tipo, limite_mensal, cor, descricao, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $sql->execute([...$dados, $usuarioId]);
    $mensagem = 'cadastrada';
} else {
    $sql = $banco->prepare(
        'UPDATE categorias SET codigo = ?, nome = ?, tipo = ?, limite_mensal = ?, cor = ?, descricao = ?
         WHERE id = ? AND usuario_id = ?'
    );
    $sql->execute([...$dados, $id, $usuarioId]);
    $mensagem = 'alterada';
}

$detalhes = [
    "Código gerado: $codigo",
    'Tipo: ' . ucfirst($tipo),
    "Cor: $cor",
];

if ($tipo === 'despesa') {
    $detalhes[] = 'Limite mensal: ' . moeda($limiteBanco);
    $detalhes[] = 'Isso equivale a cerca de ' . moeda($limiteBanco / 4) . ' por semana.';
} else {
    $detalhes[] = 'Categorias de receita não têm limite de gasto.';
}

responderSucesso("Categoria \"$nome\" $mensagem com sucesso!", $detalhes);
