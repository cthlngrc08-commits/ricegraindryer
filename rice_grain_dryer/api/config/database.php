<?php
class Database {
    private string $host = 'localhost';
    private string $database = 'rice_grain_dryer';
    private string $username = 'root';
    private string $password = '';

    public function connect(): PDO {
        $pdo = new PDO(
            "mysql:host={$this->host};dbname={$this->database};charset=utf8mb4",
            $this->username,
            $this->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    }
}
