<?php
// CRUD DE CLIENTES (todas as operaçoes exigem administrador)
require __DIR__ . '/config.php';

exigir_admin();

$pdo    = conectar();
$metodo = $_SERVER['REQUEST_METHOD'];
$id     = (int) ($_GET['id'] ?? 0);


function ler_cliente(): array
{
    $dados = entrada();
    falhar_validacao(validar($dados, [
        'nome'     => ['required', 'min:3', 'max:100'],
        'cpf'      => ['required', 'cpf'],
        'email'    => ['required', 'email', 'max:120'],
        'telefone' => ['tel'],
        'senha'    => ['min:6', 'max:72'],
    ]));

    $telefone = trim((string) ($dados['telefone'] ?? ''));

    return [
        trim($dados['nome']),
        formatar_cpf($dados['cpf']),
        trim($dados['email']),
        $telefone === '' ? null : $telefone,
        (string) ($dados['senha'] ?? ''),
    ];
}


switch ($metodo) {
    case 'GET':
        $stmt = $pdo->query('SELECT id, nome, cpf, email, telefone, perfil FROM clientes ORDER BY nome');

        $clientes = [];
        foreach ($stmt->fetchAll() as $c) {
            $c['id'] = (int) $c['id'];
            $clientes[] = $c;
        }
        responder($clientes);
        break;

    case 'POST':
        [$nome, $cpf, $email, $telefone, $senha] = ler_cliente();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO clientes (nome, cpf, email, telefone, senha_hash) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nome,
                $cpf,
                $email,
                $telefone,
                $senha !== '' ? password_hash($senha, PASSWORD_DEFAULT) : null,
            ]);
        } catch (PDOException $e) {
            tratar_duplicado($e);
            throw $e;
        }

        responder(['id' => (int) $pdo->lastInsertId()], 201);
        break;

    case 'PUT':
        if (!$id) {
            responder(['erro' => 'Informe o id do cliente.'], 400);
        }
        [$nome, $cpf, $email, $telefone, $senha] = ler_cliente();

        $existe = $pdo->prepare('SELECT 1 FROM clientes WHERE id = ?');
        $existe->execute([$id]);
        if (!$existe->fetchColumn()) {
            responder(['erro' => 'Cliente não encontrado.'], 404);
        }

        $sql    = 'UPDATE clientes SET nome = ?, cpf = ?, email = ?, telefone = ?';
        $params = [$nome, $cpf, $email, $telefone];
        if ($senha !== '') {
            $sql      .= ', senha_hash = ?';
            $params[]  = password_hash($senha, PASSWORD_DEFAULT);
        }
        $sql      .= ' WHERE id = ?';
        $params[]  = $id;

        try {
            $pdo->prepare($sql)->execute($params);
        } catch (PDOException $e) {
            tratar_duplicado($e);
            throw $e;
        }

        responder(['id' => $id]);
        break;

    case 'DELETE':
        if (!$id) {
            responder(['erro' => 'Informe o id do cliente.'], 400);
        }
        if ($id === usuario()['id']) {
            responder(['erro' => 'Você não pode excluir a própria conta.'], 409);
        }

        $stmt = $pdo->prepare('DELETE FROM clientes WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            responder(['erro' => 'Cliente não encontrado.'], 404);
        }

        responder(['ok' => true]);
        break;

    default:
        responder(['erro' => 'Método não permitido.'], 405);
}
