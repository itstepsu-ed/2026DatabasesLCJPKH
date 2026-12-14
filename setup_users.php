
<?php

if (PHP_SAPI !== 'cli') {
    exit("Run this script from the terminal.");
}

require_once __DIR__ . "/includes/connection.php";

// Create the users table.
$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        user_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        user_role VARCHAR(20) NOT NULL,
        student_id INT UNIQUE,
        employer_id INT UNIQUE,
        co_op_coordinator_id INT UNIQUE,

        FOREIGN KEY (student_id)
            REFERENCES student(student_id),

        FOREIGN KEY (employer_id)
            REFERENCES employer(employer_id),

        FOREIGN KEY (co_op_coordinator_id)
            REFERENCES co_op_coordinator(co_op_coordinator_id),

        CHECK (
            (user_role = 'student'
                AND student_id IS NOT NULL
                AND employer_id IS NULL
                AND co_op_coordinator_id IS NULL)
            OR
            (user_role = 'employer'
                AND student_id IS NULL
                AND employer_id IS NOT NULL
                AND co_op_coordinator_id IS NULL)
            OR
            (user_role = 'coordinator'
                AND student_id IS NULL
                AND employer_id IS NULL
                AND co_op_coordinator_id IS NOT NULL)
                )
              )
");

$password = password_hash("Demo123!", PASSWORD_DEFAULT);

$sql = "INSERT INTO users
        (username, password_hash, user_role,
        student_id, employer_id, co_op_coordinator_id)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE username = username";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "student", $password, "student", 101, null, null
]);
$stmt->execute([
    "employer", $password, "employer", null, 1, null
]);
$stmt->execute([
    "coordinator", $password, "coordinator", null, null, 1
]);
echo "User accounts created successfully!\n";
