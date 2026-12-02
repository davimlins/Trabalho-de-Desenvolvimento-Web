<?php
// CRUD DE CATEGORIAS (leitura publica, escrita so para admin)
require __DIR__ . '/config.php';

$pdo    = conectar();
$metodo = $_SERVER['REQUEST_METHOD'];
$id     = (int) ($_GET['id'] ?? 0);
function ler_categoria(): array
{
    $dados = entrada();
    falhar_validacao(validar($dados, [
        'nome'      => ['required', 'min:3', 'max:60'],
        'descricao' => ['max:200'],
    ]));

    return [trim($dados['nome']), trim((string) ($dados['descricao'] ?? ''))];
}


switch ($metodo) {
    case 'GET':
        $stmt = $pdo->query(
            'SELECT c.id, c.nome, c.descricao, COUNT(p.id) AS total_produtos
             FROM categorias c
             LEFT JOIN produtos p ON p.categoria_id = c.id
             GROUP BY c.id, c.nome, c.descricao
             ORDER BY c.nome'
        );

        $categorias = [];
        foreach ($stmt->fetchAll() as $c) {
            $categorias[] = [
                'id'             => (int) $c['id'],
                'nome'           => $c['nome'],
                'descricao'      => $c['descricao'],
                'total_produtos' => (int) $c['total_produtos'],
            ];
        }
        responder($categorias);
        break;

    case 'POST':
        exigir_admin();
        [$nome, $descricao] = ler_categoria();

        try {
            $stmt = $pdo->prepare('INSERT INTO categorias (nome, descricao) VALUES (?, ?)');
            $stmt->execute([$nome, $descricao]);
        } catch (PDOException $e) {
            tratar_duplicado($e);
            throw $e;
        }

        responder(['id' => (int) $pdo->lastInsertId()], 201);
        break;

    case 'PUT':
        exigir_admin();
        if (!$id) {
            responder(['erro' => 'Informe o id da categoria.'], 400);
        }
        [$nome, $descricao] = ler_categoria();

        $existe = $pdo->prepare('SELECT 1 FROM categorias WHERE id = ?');
        $existe->execute([$id]);
        if (!$existe->fetchColumn()) {
            responder(['erro' => 'Categoria não encontrada.'], 404);
        }

        try {
            $stmt = $pdo->prepare('UPDATE categorias SET nome = ?, descricao = ? WHERE id = ?');
            $stmt->execute([$nome, $descricao, $id]);
        } catch (PDOException $e) {
            tratar_duplicado($e);
            throw $e;
        }

        responder(['id' => $id]);
        break;

    case 'DELETE':
        exigir_admin();
        if (!$id) {
            responder(['erro' => 'Informe o id da categoria.'], 400);
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM categorias WHERE id = ?');
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1451) {
                responder(['erro' => 'Não é possível excluir: existem produtos nesta categoria.'], 409);
            }
            throw $e;
        }

        if ($stmt->rowCount() === 0) {
            responder(['erro' => 'Categoria não encontrada.'], 404);
        }
        responder(['ok' => true]);
        break;

    default:
        responder(['erro' => 'Método não permitido.'], 405);
}
