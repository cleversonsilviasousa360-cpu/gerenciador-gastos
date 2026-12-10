<?php
// Conexão com o MySQL usando PDO.
const DB_HOST  = 'localhost';
const DB_NOME  = 'meubolso';
const DB_USER  = 'root';
const DB_SENHA = '';

function conexao(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
                DB_USER,
                DB_SENHA,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            responderErro(['Não foi possível conectar ao banco de dados. Verifique se o MySQL está ligado e se o script banco.sql foi executado.']);
        }
    }

    return $pdo;
}
