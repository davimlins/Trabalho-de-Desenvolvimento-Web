<?php
// RECEBE O FORMULARIO DE CONTATO E GRAVA NA TABELA "mensagens"
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['erro' => 'Método não permitido.'], 405);
}

$dados = entrada();
falhar_validacao(validar($dados, [
    'nome'     => ['required', 'min:3', 'max:100'],
    'email'    => ['required', 'email', 'max:120'],
    'assunto'  => ['required', 'max:60'],
    'mensagem' => ['required', 'min:10', 'max:500'],
]));

$stmt = conectar()->prepare(
    'INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (?, ?, ?, ?)'
);
$stmt->execute([
    trim($dados['nome']),
    trim($dados['email']),
    trim($dados['assunto']),
    trim($dados['mensagem']),
]);

responder(['ok' => true], 201);
