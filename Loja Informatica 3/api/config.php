<?php
// CONFIGURAÇÃO, CONEXAO COM O BANCO DE E FUNÇOES USADAS PELSO OUTROS ARQUIVOS DA API
//PRECISA DE PHP 8.0 OU SUPERIOR (usa match e str_contains)

const DB_HOST = 'localhost';
const DB_NAME = 'loja_informatica';
const DB_USER = 'root';
const DB_PASS = '';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');


function responder($dados, int $status = 200)
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(function ($e) {
    error_log((string) $e);
    responder(['erro' => 'Erro interno do servidor.'], 500);
});


function conectar(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $opcoes = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opcoes);
        } catch (PDOException $e) {
            error_log((string) $e);
            responder(['erro' => 'Não foi possível conectar ao banco de dados.'], 500);
        }
    }

    return $pdo;
}

function entrada(): array
{
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : [];
}

function usuario(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function exigir_admin(): void
{
    $usuario = usuario();

    if (!$usuario) {
        responder(['erro' => 'Faça login para continuar.'], 401);
    }
    if ($usuario['perfil'] !== 'admin') {
        responder(['erro' => 'Acesso restrito ao administrador.'], 403);
    }
}


function cpf_valido(string $cpf): bool
{
    $c = preg_replace('/\D/', '', $cpf);
    if (strlen($c) !== 11 || preg_match('/^(\d)\1+$/', $c)) {
        return false;
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $c[$i] * ($t + 1 - $i);
        }
        if ((($soma * 10) % 11) % 10 !== (int) $c[$t]) {
            return false;
        }
    }

    return true;
}

function formatar_cpf(string $cpf): string
{
    $numeros = preg_replace('/\D/', '', $cpf);
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $numeros);
}

function validar(array $dados, array $regras): array
{
    $erros = [];

    foreach ($regras as $campo => $lista) {
        $valor = trim((string) ($dados[$campo] ?? ''));

        if ($valor === '') {
            if (in_array('required', $lista, true)) {
                $erros[$campo] = 'Campo obrigatório.';
            }
            continue;
        }

        foreach ($lista as $regra) {
            [$nome, $arg] = array_pad(explode(':', $regra, 2), 2, null);

            $mensagem = match ($nome) {
                'min'   => mb_strlen($valor) < (int) $arg ? "Use pelo menos $arg caracteres." : null,
                'max'   => mb_strlen($valor) > (int) $arg ? "Use no máximo $arg caracteres." : null,
                'email' => filter_var($valor, FILTER_VALIDATE_EMAIL) ? null : 'E-mail inválido.',
                'cpf'   => cpf_valido($valor) ? null : 'CPF inválido.',
                'tel'   => preg_match('/^\(\d{2}\) 9?\d{4}-\d{4}$/', $valor)
                            ? null
                            : 'Telefone inválido. Ex.: (41) 99999-0000',
                'num'   => (is_numeric($valor) && (float) $valor >= (float) $arg)
                            ? null
                            : "Informe um número maior ou igual a $arg.",
                'ate'   => (is_numeric($valor) && (float) $valor <= (float) $arg)
                            ? null
                            : "Valor máximo permitido: $arg.",
                'int'   => preg_match('/^\d+$/', $valor) ? null : 'Use um número inteiro.',
                default => null,
            };

            if ($mensagem) {
                $erros[$campo] = $mensagem;
                break;
            }
        }
    }

    return $erros;
}

function falhar_validacao(array $erros): void
{
    if ($erros) {
        responder(['erro' => 'Corrija os campos destacados.', 'erros' => $erros], 422);
    }
}

function tratar_duplicado(PDOException $e): void
{
    if (($e->errorInfo[1] ?? 0) !== 1062) {
        return;
    }

    $detalhe = $e->errorInfo[2] ?? '';
    $conhecidos = [
        'uq_clientes_email'  => ['email', 'Este e-mail já está cadastrado.'],
        'uq_clientes_cpf'    => ['cpf',   'Este CPF já está cadastrado.'],
        'uq_categorias_nome' => ['nome',  'Já existe uma categoria com esse nome.'],
    ];

    foreach ($conhecidos as $indice => [$campo, $mensagem]) {
        if (str_contains($detalhe, $indice)) {
            responder(['erro' => $mensagem, 'erros' => [$campo => $mensagem]], 409);
        }
    }
}
