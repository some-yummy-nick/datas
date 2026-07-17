<?php

namespace App\Support;

use PDO;

final class Database
{
    private ?PDO $pdo = null;

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $host = env_value('DB_HOST', 'mysql');
        $port = env_value('DB_PORT', '3306');
        $database = env_value('DB_DATABASE', 'marketplace');
        $username = env_value('DB_USERNAME', 'app');
        $password = env_value('DB_PASSWORD', 'app');

        $this->pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $this->pdo;
    }
}
