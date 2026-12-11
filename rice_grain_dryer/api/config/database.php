<?php
class Database {
    private string $host = 'cmxi6goj31w0401o1nh2r0eq5-addon-mysql';
    private string $database = 'ethiodeploy';
    private string $username = 'ethiodeploy';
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
