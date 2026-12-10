<?php
// Funções usadas por todos os arquivos PHP.

date_default_timezone_set('America/Sao_Paulo');

header('Content-Type: application/json; charset=utf-8');

// Liga a sessão ($_SESSION) em todos os arquivos
session_start();

require_once __DIR__ . '/conexao.php';

// Sem usuário na sessão: responde 401 e para o script
function exigirLogin(): int
{
    if (!isset($_SESSION['usuario'])) {
        http_response_code(401);
        echo json_encode([
            'sucesso'    => false,
            'naoLogado'  => true,
            'erros'      => ['Faça login para continuar.'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    return (int) $_SESSION['usuario']['id'];
}

function acao(): string
{
    return campo('acao') ?: 'salvar';
}

function idRecebido(): int
{
    $id = campo('id');
    return preg_match('/^[0-9]+$/', $id) ? (int) $id : 0;
}

function responderLista(array $itens): void
{
    echo json_encode([
        'sucesso' => true,
        'itens'   => $itens,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function excluirRegistro(string $tabela, int $id, int $usuarioId, string $emUso = ''): void
{
    try {
        $sql = conexao()->prepare("DELETE FROM $tabela WHERE id = ? AND usuario_id = ?");
        $sql->execute([$id, $usuarioId]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responderErro([$emUso ?: 'Este registro está em uso e não pode ser excluído.']);
        }
        throw $e;
    }

    if ($sql->rowCount() === 0) {
        responderErro(['Registro não encontrado.']);
    }
    responderSucesso('Registro excluído com sucesso!');
}

function aceitarSomentePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        responderErro(['Este endereço aceita apenas requisições POST.']);
    }
}

function campo(string $nome): string
{
    return trim($_POST[$nome] ?? '');
}

function tamanho(string $texto): int
{
    return preg_match_all('/./us', $texto);
}

function tirarAcentos(string $texto): string
{
    return strtr($texto, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'Ç' => 'C', 'Ñ' => 'N',
    ]);
}

function dataValida(string $texto): bool
{
    $data = DateTime::createFromFormat('Y-m-d', $texto);
    return $data !== false && $data->format('Y-m-d') === $texto;
}

function moeda(float $valor): string
{
    $sinal = $valor < 0 ? '-' : '';
    return $sinal . 'R$ ' . number_format(abs($valor), 2, ',', '.');
}

function dataBr(string $texto): string
{
    return DateTime::createFromFormat('Y-m-d', $texto)->format('d/m/Y');
}

// Respostas em JSON para o JavaScript (as duas encerram com exit)
function responderSucesso(string $mensagem, array $detalhes = [], array $extras = []): void
{
    echo json_encode([
        'sucesso'  => true,
        'mensagem' => $mensagem,
        'detalhes' => $detalhes,
    ] + $extras, JSON_UNESCAPED_UNICODE);
    exit;
}

function responderErro(array $erros): void
{
    if (http_response_code() === 200) {
        http_response_code(422);
    }
    echo json_encode([
        'sucesso' => false,
        'erros'   => $erros,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
