
<?php

if (PHP_SAPI !== 'cli') {
    exit("Run this script from the terminal.");
}

$host = "localhost";
$username = "root";
$database = "workterm_management";

echo "Enter your MySQL root password: ";
$password = trim(fgets(STDIN));

try {
    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    echo "Connected to MySQL successfully.\n";

    $pdo->exec("CREATE DATABASE IF NOT EXISTS $database");
    $pdo->exec("USE $database");

    echo "Database created or selected.\n";

    function runSQLFile($pdo, $filename) {
        $sql = file_get_contents(__DIR__ . "/sql/" . $filename);

        if ($sql === false) {
            throw new RuntimeException("Cannot read " . $filename);
        }

        foreach (explode(";", $sql) as $statement) {
            if (trim($statement) !== "") {
                $pdo->exec($statement);
            }
        }
    }

    runSQLFile($pdo, "WorkTermManagementDDL.sql");
    echo "Tables created successfully.\n";

    runSQLFile($pdo, "SampleData.sql");
    echo "Sample data inserted successfully.\n";

    echo "Database setup complete!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
