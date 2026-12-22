<?php

class Database
{
    private string $host = 'localhost';
    private string $dbname = 'db_vehicle_rental';
    private string $username = 'root';
    private string $password = '';

    private ?PDO $conn = null;

    public function connect(): PDO
    {
        if ($this->conn === null) {
            try {
                $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";

                $this->conn = new PDO(
                    $dsn,
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                die('Database connection failed. Please ensure MySQL is running and db_vehicle_rental exists.');
            }
        }

        return $this->conn;
    }

    // Backward-compatible alias
    public function getConnection(): PDO
    {
        return $this->connect();
    }
}
