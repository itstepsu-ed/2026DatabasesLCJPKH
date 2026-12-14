
<?php
session_start();
require_once __DIR__ . "/../includes/connection.php";

// Restrict access to employers.
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "employer") {
header("Location: ../databaselogin.php");
    exit;
}

$id = $_SESSION["employer_id"];
$message = $_SESSION["message"] ?? "";
unset($_SESSION["message"]);

$_SESSION["csrf_token"] ??= bin2hex(random_bytes(32));

// Execute SQL queries.
function query($sql, $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Safely display values.
function h($value) {
    return htmlspecialchars((string)$value);
}

// Generate an HTML table from SQL results.
function showTable($rows) {
    if (!$rows) {
        echo "<p>No records found.</p>";
        return;
    }

    echo "<table><tr>";

    foreach (array_keys($rows[0]) as $heading) {
        echo "<th>" . h($heading) . "</th>";
    }

    echo "</tr>";

    foreach ($rows as $row) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . h($value ?? "Pending") . "</td>";
        }
        echo "</tr>";
    }

    echo "</table>";
}

// Handle submitted forms.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
            throw new Exception("Invalid request.");
        }

        // Update company profile.
        if (isset($_POST["update_profile"])) {
            $name = trim($_POST["company_name"]);
            $email = trim($_POST["email_address"]);
            $phone = trim($_POST["phone_number"]);

            if (!$name || !$phone || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid company information.");
            }

            query("UPDATE employer
                   SET company_name = ?, email_address = ?, phone_number = ?
                   WHERE employer_id = ?", [$name, $email, $phone, $id]);

            $_SESSION["message"] = "Profile updated successfully.";
        }

        // Submit a new position.
        if (isset($_POST["add_position"])) {
            $title = trim($_POST["job_title"]);
            $location = trim($_POST["location"]);
            $salary = $_POST["salary"];

            if (!$title || !$location || !is_numeric($salary)
                || $salary <= 0 || $salary > 99999999.99) {
                throw new Exception("Invalid position details.");
            }

            $pdo->beginTransaction();

            $positionId = query("SELECT COALESCE(MAX(position_id), 0) + 1
                                 FROM positions")->fetchColumn();

            query("INSERT INTO positions
                   (position_id, Salary, Location, Job_Title,
                    co_op_coordinator_id, is_filled, status)
                   VALUES (?, ?, ?, ?, ?, FALSE, 'Pending')",
                   [$positionId, $salary, $location, $title,
                    $_POST["coordinator_id"]]);

            query("INSERT INTO offer VALUES (?, ?)", [$positionId, $id]);

            $pdo->commit();
            $_SESSION["message"] = "Position submitted for approval.";
        }

        header("Location: employer.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e instanceof PDOException
            ? "Unable to save changes."
            : $e->getMessage();
    }
}

// Retrieve company information.
$company = query("SELECT * FROM employer WHERE employer_id = ?", [$id])->fetch();

$coordinators = query("SELECT * FROM co_op_coordinator")->fetchAll();

// Retrieve the employer's positions.
$positions = query("
    SELECT p.position_id AS ID, p.Job_Title AS 'Job Title',
           p.Location, p.Salary, p.status AS Status,
           CASE WHEN p.is_filled THEN 'Yes' ELSE 'No' END AS Filled
    FROM positions p
    JOIN offer o ON p.position_id = o.position_id
    WHERE o.employer_id = ?", [$id])->fetchAll();

// Retrieve applicants.
$applicants = query("
    SELECT p.Job_Title AS 'Job Title', s.Student_name AS Student,
           s.gpa AS GPA, a.application_Date AS 'Application Date'
    FROM offer o
    JOIN positions p ON o.position_id = p.position_id
    JOIN apply_to a ON p.position_id = a.position_id
    JOIN student s ON a.student_id = s.student_id
    WHERE o.employer_id = ?", [$id])->fetchAll();

// Retrieve successful placements.
$placements = query("
    SELECT s.Student_name AS Student, p.Job_Title AS 'Job Title',
           w.start_date AS 'Start Date', w.end_date AS 'End Date',
           w.grade AS Grade
    FROM offer o
    JOIN positions p ON o.position_id = p.position_id
    JOIN workterm w ON p.position_id = w.position_id
    JOIN student s ON w.student_id = s.student_id
    WHERE o.employer_id = ?", [$id])->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employer Dashboard</title>
<link rel="stylesheet" href="../css/databaselogin.css">
    <style>
        body { display: block; padding: 30px; }
        .dashboard { max-width: 1100px; margin: auto; background: white;
                     padding: 25px; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #2d6cdf; color: white; }
        input, select { display: block; padding: 10px; margin-bottom: 10px;
                        width: 100%; max-width: 400px; }
        button { padding: 10px; background: #2d6cdf; color: white;
                 border: none; cursor: pointer; border-radius: 4px; }
    </style>
</head>

<body>
<div class="dashboard">

    <h1>Employer Dashboard</h1>
    <p>Welcome, <?= h($company["company_name"]) ?></p>
<a href="../dashboard.php">Back to Dashboard</a>
    <p><?= h($message) ?></p>

    <h2>Company Profile</h2>

    <form method="post">
        <input type="hidden" name="csrf_token"
               value="<?= h($_SESSION["csrf_token"]) ?>">

        <label>Company Name</label>
        <input name="company_name"
               value="<?= h($company["company_name"]) ?>" maxlength="100" required>

        <label>Email Address</label>
        <input type="email" name="email_address"
               value="<?= h($company["email_address"]) ?>" maxlength="100" required>

        <label>Phone Number</label>
        <input name="phone_number"
               value="<?= h($company["phone_number"]) ?>" maxlength="20" required>

        <button name="update_profile">Update Profile</button>
    </form>

    <h2>Advertise a New Position</h2>

    <form method="post">
        <input type="hidden" name="csrf_token"
               value="<?= h($_SESSION["csrf_token"]) ?>">

        <label>Job Title</label>
        <input name="job_title" maxlength="100" required>

        <label>Location</label>
        <input name="location" maxlength="100" required>

        <label>Salary</label>
        <input type="number" name="salary" min="0.01"
               max="99999999.99" step="0.01" required>

        <label>Co-op Coordinator</label>
        <select name="coordinator_id" required>
            <?php foreach ($coordinators as $c): ?>
                <option value="<?= h($c["co_op_coordinator_id"]) ?>">
                    <?= h($c["name"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button name="add_position">Submit Position</button>
    </form>

    <h2>My Positions</h2>
    <?php showTable($positions); ?>

    <h2>Review Applicants</h2>
    <?php showTable($applicants); ?>

    <h2>Successful Work Term Placements</h2>
    <?php showTable($placements); ?>

</div>
</body>
</html>
