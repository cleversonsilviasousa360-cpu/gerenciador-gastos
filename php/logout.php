<?php
// Logout: encerra a sessão.
require __DIR__ . '/funcoes.php';

$_SESSION = [];
session_destroy();

responderSucesso('Você saiu do sistema.');
