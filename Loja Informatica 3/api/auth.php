<?php
// auth.php?acao=sessao (GET) | login (POST) | cadastro (POST) | logout (POST)
require __DIR__ . '/config.php';

$acao   = $_GET['acao'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'];


if ($acao === 'sessao' && $metodo === 'GET') {
    responder(['usuario' => usuario()]);
}

if ($acao === 'logout' && $metodo === 'POST') {
    $_SESSION = [];
    session_destroy();
    responder(['ok' => true]);
}

if ($acao === 'login' && $metodo === 'POST') {
    $dados = entrada();
    falhar_validacao(validar($dados, [
        'email' => ['required', 'email'],
        'senha' => ['required'],
    ]));

    $stmt = conectar()->prepare('SELECT id, nome, senha_hash, perfil FROM clientes WHERE email = ?');
    $stmt->execute([trim($dados['email'])]);
    $cliente = $stmt->fetch();

    $senhaOk = $cliente
        && $cliente['senha_hash']
        && password_verify((string) $dados['senha'], $cliente['senha_hash']);

    if (!$senhaOk) {
        responder(['erro' => 'E-mail ou senha incorretos.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $cliente['id'],
        'nome'   => $cliente['nome'],
        'perfil' => $cliente['perfil'],
    ];
    responder(['usuario' => $_SESSION['usuario']]);
}

if ($acao === 'cadastro' && $metodo === 'POST') {
    $dados = entrada();
    $erros = validar($dados, [
        'nome'     => ['required', 'min:3', 'max:100'],
        'cpf'      => ['required', 'cpf'],
        'telefone' => ['tel'],
        'email'    => ['required', 'email', 'max:120'],
        'senha'    => ['required', 'min:6', 'max:72'],
    ]);
    if (($dados['senha2'] ?? '') !== ($dados['senha'] ?? '')) {
        $erros['senha2'] = 'As senhas não coincidem.';
    }
    falhar_validacao($erros);

    $telefone = trim((string) ($dados['telefone'] ?? ''));

    try {
        $stmt = conectar()->prepare(
            'INSERT INTO clientes (nome, cpf, email, telefone, senha_hash) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($dados['nome']),
            formatar_cpf($dados['cpf']),
            trim($dados['email']),
            $telefone === '' ? null : $telefone,
            password_hash((string) $dados['senha'], PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $e) {
        tratar_duplicado($e);
        throw $e;
    }

    responder(['ok' => true], 201);
}

responder(['erro' => 'Ação inválida.'], 400);
