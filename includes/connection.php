
<?php

$host = "localhost";
$database = "workterm_management";
$username = "root";
$password = getenv("WORKTERM_DB_PASSWORD");

if ($password === false) {
    $password = "";
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    if (PHP_SAPI === 'cli' &&
        realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {

        echo "Database connected successfully!\n";

        $result = $pdo->query("SELECT COUNT(*) FROM positions");

        echo "Total positions: " . $result->fetchColumn();
    }

} catch (PDOException $e) {
    exit("Database connection failed.");
}
