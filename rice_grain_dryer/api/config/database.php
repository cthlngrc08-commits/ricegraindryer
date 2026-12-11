<?php
class Database {
    private function env(array $names, $default = '') {
        foreach ($names as $n) {
            $v = getenv($n);
            if ($v === false && isset($_ENV[$n])) $v = $_ENV[$n];
            if ($v === false && isset($_SERVER[$n])) $v = $_SERVER[$n];
            if ($v !== false && $v !== '') return $v;
        }
        return $default;
    }

    public function settings(): array {
        $host = $this->env(['DB_HOST', 'MYSQL_HOST', 'MYSQLHOST'], 'cmxi6goj31w0401o1nh2r0eq5-addon-mysql');
        $port = $this->env(['DB_PORT', 'MYSQL_PORT', 'MYSQLPORT'], '3306');
        $name = $this->env(['DB_NAME', 'MYSQL_DATABASE', 'MYSQLDATABASE'], 'ethiodeploy');
        $user = $this->env(['DB_USER', 'MYSQL_USER', 'MYSQLUSER'], 'ethiodeploy');
        $pass = $this->env(['DB_PASS', 'DB_PASSWORD', 'MYSQL_PASSWORD', 'MYSQLPASSWORD'], '');

        // Single URL such as mysql://user:pass@host:3306/dbname
        $url = $this->env(['DATABASE_URL', 'MYSQL_URL', 'DB_URL'], '');
        if ($url !== '') {
            $p = parse_url($url);
            if ($p) {
                $host = $p['host'] ?? $host;
                $port = $p['port'] ?? $port;
                $user = isset($p['user']) ? urldecode($p['user']) : $user;
                $pass = isset($p['pass']) ? urldecode($p['pass']) : $pass;
                $name = isset($p['path']) ? ltrim($p['path'], '/') : $name;
            }
        }
        return compact('host', 'port', 'name', 'user', 'pass');
    }

    public function connect(): PDO {
        $s = $this->settings();
        return new PDO(
            "mysql:host={$s['host']};port={$s['port']};dbname={$s['name']};charset=utf8mb4",
            $s['user'],
            $s['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    }
}
