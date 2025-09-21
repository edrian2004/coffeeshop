<?php
// db_connect.php
// Usage: include_once("db_connect.php");
// Update Config constants for your environment.

class Config {
    public const DB_HOST = "localhost";
    public const DB_NAME = "coffee_pos";
    public const DB_USER = "root";
    public const DB_PASS = ""; // set your MySQL password here
    public const DB_CHARSET = "utf8mb4";
}

class DBConnect {
    private $pdo;

    public function __construct() {
        $dsn = "mysql:host=" . Config::DB_HOST . ";dbname=" . Config::DB_NAME . ";charset=" . Config::DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $this->pdo = new PDO($dsn, Config::DB_USER, Config::DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die("Database connection failed: " . htmlspecialchars($e->getMessage()));
        }
    }

    public function getConnection() {
        return $this->pdo;
    }
}

// Create $pdo for convenience in other files
$pdo = (new DBConnect())->getConnection();
