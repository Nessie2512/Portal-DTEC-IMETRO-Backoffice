<?php
/**
 * Ligação PDO à base de dados (singleton).
 * - Prepared statements reais (ATTR_EMULATE_PREPARES = false) contra SQL Injection.
 * - Tentativas repetidas na ligação: evita falhas por arranque lento do MySQL
 *   (race condition), complementando o healthcheck do docker-compose.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $lastError = null;
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
            sleep(2);
        }
    }

    error_log('Falha ao ligar à base de dados: ' . ($lastError ? $lastError->getMessage() : 'desconhecido'));
    http_response_code(503);
    exit('Serviço temporariamente indisponível. Tente novamente dentro de instantes.');
}
