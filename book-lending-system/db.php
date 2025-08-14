<?php
class Database {
    private $host = 'localhost';  // Your MySQL host
    private $db   = 'book_lending';  // Your database name
    private $user = 'root';  // Your MySQL username
    private $pass = '';  // Your MySQL password (leave empty if no password)
    private $charset = 'utf8mb4';  // Character set for better encoding
    private $pdo;  // PDO instance

    // Constructor
    public function __construct() {
        $this->connect();
    }

    // Create a PDO connection
    private function connect() {
        $dsn = "mysql:host=$this->host;dbname=$this->db;charset=$this->charset";  // Data Source Name (DSN)
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Enable exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Fetch results as associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                   // Use real prepared statements
        ];

        try {
            // Create a PDO instance and establish a connection
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            // If connection fails, throw an error
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }
    }

    // Get PDO instance
    public function getConnection() {
        return $this->pdo;
    }
}
?>
