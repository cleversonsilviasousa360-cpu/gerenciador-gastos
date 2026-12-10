<?php
// Diz ao JavaScript quem está logado.
require __DIR__ . '/funcoes.php';
exigirLogin();

responderSucesso('Usuário logado', [], ['usuario' => $_SESSION['usuario']]);
