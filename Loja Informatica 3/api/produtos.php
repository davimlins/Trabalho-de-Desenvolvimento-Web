<?php
// CRUD de produtos
//   GET    produtos.php[?q=&categoria=&ordem=nome|menor|maior&destaques=1]  lista (público)
//   GET    produtos.php?id=1                                                um produto (público)
//   POST   produtos.php          (JSON)  cadastra  (admin)
//   PUT    produtos.php?id=1     (JSON)  atualiza  (admin)
//   DELETE produtos.php?id=1             exclui    (admin)
require __DIR__ . '/config.php';

$pdo    = conectar();
$metodo = $_SERVER['REQUEST_METHOD'];
$id     = (int) ($_GET['id'] ?? 0);

const SQL_BASE = 'SELECT p.id, p.nome, p.descricao, p.preco, p.estoque, p.categoria_id, c.nome AS categoria_nome
                  FROM produtos p
                  JOIN categorias c ON c.id = p.categoria_id';


function formatar_produto(array $p): array
{
    return [
        'id'             => (int) $p['id'],
        'nome'           => $p['nome'],
        'descricao'      => $p['descricao'],
        'preco'          => (float) $p['preco'],
        'estoque'        => (int) $p['estoque'],
        'categoria_id'   => (int) $p['categoria_id'],
        'categoria_nome' => $p['categoria_nome'],
    ];
}

function ler_produto(): array
{
    $dados = entrada();
    falhar_validacao(validar($dados, [
        'nome'         => ['required', 'min:3', 'max:120'],
        'categoria_id' => ['required', 'int'],
        'preco'        => ['required', 'num:0.01', 'ate:99999999.99'],
        'estoque'      => ['required', 'int', 'ate:1000000'],
        'descricao'    => ['max:500'],
    ]));

    return [
        trim($dados['nome']),
        trim((string) ($dados['descricao'] ?? '')),
        round((float) $dados['preco'], 2),
        (int) $dados['estoque'],
        (int) $dados['categoria_id'],
    ];
}

function categoria_existe(PDO $pdo, int $categoriaId): void
{
    $stmt = $pdo->prepare('SELECT 1 FROM categorias WHERE id = ?');
    $stmt->execute([$categoriaId]);

    if (!$stmt->fetchColumn()) {
        responder([
            'erro'  => 'Categoria inválida.',
            'erros' => ['categoria_id' => 'Categoria inválida.'],
        ], 422);
    }
}


switch ($metodo) {
    case 'GET':
        // PRODUTO UNICO
        if ($id) {
            $stmt = $pdo->prepare(SQL_BASE . ' WHERE p.id = ?');
            $stmt->execute([$id]);
            $produto = $stmt->fetch();

            if (!$produto) {
                responder(['erro' => 'Produto não encontrado.'], 404);
            }
            responder(formatar_produto($produto));
        }

        // LISTA COM FILTROS
        $where  = [];
        $params = [];

        if (!empty($_GET['q'])) {
            $where[]  = 'p.nome LIKE ?';
            $params[] = '%' . addcslashes((string) $_GET['q'], '%_\\') . '%';
        }
        if (!empty($_GET['categoria'])) {
            $where[]  = 'p.categoria_id = ?';
            $params[] = (int) $_GET['categoria'];
        }

        $destaques = !empty($_GET['destaques']);
        if ($destaques) {
            $where[] = 'p.estoque > 0';
        }

        $ordens = [
            'nome'  => 'p.nome ASC',
            'menor' => 'p.preco ASC',
            'maior' => 'p.preco DESC',
        ];
        $ordem = $ordens[$_GET['ordem'] ?? 'nome'] ?? $ordens['nome'];

        $sql = SQL_BASE;
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $ordem;
        if ($destaques) {
            $sql .= ' LIMIT 4';
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $produtos = [];
        foreach ($stmt->fetchAll() as $p) {
            $produtos[] = formatar_produto($p);
        }
        responder($produtos);
        break;

    case 'POST':
        exigir_admin();
        [$nome, $descricao, $preco, $estoque, $categoriaId] = ler_produto();
        categoria_existe($pdo, $categoriaId);

        $stmt = $pdo->prepare(
            'INSERT INTO produtos (nome, descricao, preco, estoque, categoria_id) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nome, $descricao, $preco, $estoque, $categoriaId]);

        responder(['id' => (int) $pdo->lastInsertId()], 201);
        break;

    case 'PUT':
        exigir_admin();
        if (!$id) {
            responder(['erro' => 'Informe o id do produto.'], 400);
        }
        [$nome, $descricao, $preco, $estoque, $categoriaId] = ler_produto();
        categoria_existe($pdo, $categoriaId);

        $existe = $pdo->prepare('SELECT 1 FROM produtos WHERE id = ?');
        $existe->execute([$id]);
        if (!$existe->fetchColumn()) {
            responder(['erro' => 'Produto não encontrado.'], 404);
        }

        $stmt = $pdo->prepare(
            'UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, categoria_id = ? WHERE id = ?'
        );
        $stmt->execute([$nome, $descricao, $preco, $estoque, $categoriaId, $id]);

        responder(['id' => $id]);
        break;

    case 'DELETE':
        exigir_admin();
        if (!$id) {
            responder(['erro' => 'Informe o id do produto.'], 400);
        }

        $stmt = $pdo->prepare('DELETE FROM produtos WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            responder(['erro' => 'Produto não encontrado.'], 404);
        }

        responder(['ok' => true]);
        break;

    default:
        responder(['erro' => 'Método não permitido.'], 405);
}
