<?php
/**
 * Database Configuration
 * Garment Nazuli - Media Pembelajaran Tata Busana
 */

class Database {
    private static $instance = null;
    private $connection;
    
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $port;

    private function __construct() {
        $this->loadEnv();
        
        $this->host = $this->env('DB_HOST', 'localhost');
        $this->port = $this->env('DB_PORT', '3306');
        $this->dbname = $this->env('DB_NAME', 'garment_nazuli');
        $this->username = $this->env('DB_USER', 'root');
        $this->password = $this->env('DB_PASS', '');

        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $this->connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ]);
        } catch (PDOException $e) {
            if ($this->env('APP_DEBUG', 'false') === 'true') {
                die("Database Connection Error: " . $e->getMessage());
            } else {
                die("Terjadi kesalahan koneksi database. Silakan hubungi administrator.");
            }
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Load .env file
     */
    private function loadEnv() {
        $envFile = dirname(dirname(__DIR__)) . '/.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || $line[0] === '#') continue;
                if (strpos($line, '=') === false) continue;
                
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remove quotes
                if (preg_match('/^"(.*)"$/', $value, $m)) $value = $m[1];
                if (preg_match("/^'(.*)'$/", $value, $m)) $value = $m[1];
                
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }

    /**
     * Get environment variable
     */
    private function env($key, $default = null) {
        $value = getenv($key);
        if ($value === false) {
            return isset($_ENV[$key]) ? $_ENV[$key] : $default;
        }
        return $value;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Execute query with params
     */
    public static function query($sql, $params = []) {
        $db = self::getInstance()->getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch all results
     */
    public static function fetchAll($sql, $params = []) {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Fetch single row
     */
    public static function fetch($sql, $params = []) {
        return self::query($sql, $params)->fetch();
    }

    /**
     * Insert and return last insert ID
     */
    public static function insert($sql, $params = []) {
        self::query($sql, $params);
        return self::getInstance()->getConnection()->lastInsertId();
    }

    /**
     * Update and return affected rows
     */
    public static function update($sql, $params = []) {
        return self::query($sql, $params)->rowCount();
    }

    /**
     * Delete and return affected rows
     */
    public static function delete($sql, $params = []) {
        return self::query($sql, $params)->rowCount();
    }
}
