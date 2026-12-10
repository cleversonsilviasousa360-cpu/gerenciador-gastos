<?php
// CRUD de metas.
require __DIR__ . '/funcoes.php';
aceitarSomentePost();
// Só continua se tiver alguém logado
$usuarioId = exigirLogin();
$banco = conexao();

$prioridades = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'];

// LISTAR (SELECT)
if (acao() === 'listar') {
    $sql = $banco->prepare(
        "SELECT * FROM metas WHERE usuario_id = ?
          ORDER BY FIELD(prioridade, 'alta', 'media', 'baixa'), data_limite"
    );
    $sql->execute([$usuarioId]);
    $linhas = $sql->fetchAll();

    foreach ($linhas as &$linha) {
        $alvo = (float) $linha['valor_alvo'];
        $atual = (float) $linha['valor_atual'];
        $linha['alvo_br'] = moeda($alvo);
        $linha['atual_br'] = moeda($atual);
        $linha['progresso'] = number_format(min(100, $atual / $alvo * 100), 1, ',', '.') . '%';
        $linha['data_limite_br'] = dataBr($linha['data_limite']);
        $linha['prioridade_nome'] = $prioridades[$linha['prioridade']];
    }
    responderLista($linhas);
}

// EXCLUIR (DELETE)
if (acao() === 'excluir') {
    excluirRegistro('metas', idRecebido(), $usuarioId);
}

// SALVAR: valida os campos
$id         = idRecebido();
$titulo     = campo('titulo');
$valorAlvo  = campo('valor_alvo');
$valorAtual = campo('valor_atual');
$dataLimite = campo('data_limite');
$prioridade = campo('prioridade');

$erros = [];

if (tamanho($titulo) < 3) {
    $erros[] = 'Descreva o objetivo (mínimo de 3 letras).';
}

if (!is_numeric($valorAlvo) || (float) $valorAlvo <= 0) {
    $erros[] = 'O valor que deseja juntar deve ser maior que zero.';
}

if ($valorAtual === '') {
    $valorAtual = '0';
}
if (!is_numeric($valorAtual) || (float) $valorAtual < 0) {
    $erros[] = 'O valor já guardado deve ser zero ou positivo.';
}

if (!dataValida($dataLimite)) {
    $erros[] = 'Informe uma data limite válida.';
} elseif (new DateTime($dataLimite) <= new DateTime('today')) {
    $erros[] = 'A data limite precisa ser depois de hoje.';
}

if (!array_key_exists($prioridade, $prioridades)) {
    $erros[] = 'Selecione a prioridade.';
}

if (count($erros) > 0) {
    responderErro($erros);
}

$valorAlvo  = (float) $valorAlvo;
$valorAtual = (float) $valorAtual;
$dados = [$titulo, $valorAlvo, $valorAtual, $dataLimite, $prioridade];

// id vazio = INSERT (novo) | id preenchido = UPDATE (edição)
if ($id === 0) {
    $sql = $banco->prepare(
        'INSERT INTO metas (titulo, valor_alvo, valor_atual, data_limite, prioridade, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $sql->execute([...$dados, $usuarioId]);
    $mensagem = 'cadastrada';
} else {
    $sql = $banco->prepare(
        'UPDATE metas SET titulo = ?, valor_alvo = ?, valor_atual = ?, data_limite = ?, prioridade = ?
          WHERE id = ? AND usuario_id = ?'
    );
    $sql->execute([...$dados, $id, $usuarioId]);
    $mensagem = 'alterada';
}

$porcentagem = min(100, ($valorAtual / $valorAlvo) * 100);
$falta = $valorAlvo - $valorAtual;

$detalhes = [
    'Prioridade: ' . $prioridades[$prioridade],
    'Meta: ' . moeda($valorAlvo) . ' até ' . dataBr($dataLimite),
    'Progresso atual: ' . number_format($porcentagem, 1, ',', '.') . '%',
];

if ($falta <= 0) {
    $detalhes[] = 'Parabéns! Você já atingiu essa meta.';
} else {
    $intervalo = (new DateTime('today'))->diff(new DateTime($dataLimite));
    $meses = $intervalo->y * 12 + $intervalo->m + ($intervalo->d > 0 ? 1 : 0);
    $meses = max(1, $meses);

    $detalhes[] = 'Faltam ' . moeda($falta);
    $detalhes[] = "Prazo: $meses " . ($meses === 1 ? 'mês' : 'meses');
    $detalhes[] = 'Guarde ' . moeda($falta / $meses) . ' por mês para chegar lá.';
}

responderSucesso("Meta \"$titulo\" $mensagem com sucesso!", $detalhes);
