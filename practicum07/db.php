<?php
date_default_timezone_set('Europe/Kyiv');

class CountingPDO extends PDO
{
    public static int $queries = 0;

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        self::$queries++;
        return $fetchMode === null
            ? parent::query($query)
            : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}

class CountingStatement extends PDOStatement
{
    protected function __construct()
    {
    }

    public function execute(?array $params = null): bool
    {
        CountingPDO::$queries++;
        return parent::execute($params);
    }
}

$dsn = 'mysql:host=localhost;dbname=practicum4;charset=utf8mb4';

$pdo = new CountingPDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_STATEMENT_CLASS => [CountingStatement::class],
]);

return $pdo;
