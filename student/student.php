
<?php

session_start();

require_once __DIR__ . "/../includes/connection.php";

// Only allow students to access this page.
if (!isset($_SESSION["user_id"])
    || $_SESSION["role"] !== "student") {

header("Location: ../databaselogin.php");    exit;
}

$studentId = $_SESSION["student_id"];

// View available positions.
$sql = "SELECT p.position_id, p.Job_Title,
        p.Salary, p.Location, e.company_name
        FROM positions p
        JOIN offer o ON p.position_id = o.position_id
        JOIN employer e ON o.employer_id = e.employer_id
        WHERE p.is_filled = FALSE
        AND p.status = 'Approved'";

if (($_GET["location"] ?? "") === "local") {
    $sql .= " AND p.Location = 'St. John''s'";
}

$positions = $pdo->query($sql)->fetchAll();

// View employers contact information.
$employers = $pdo->query("
    SELECT company_name, email_address, phone_number
    FROM employer
")->fetchAll();

// View the student work terms.
$stmt = $pdo->prepare("
    SELECT w.workterm_id, p.Job_Title,
           w.start_date, w.end_date, w.grade
    FROM workterm w
    JOIN positions p ON w.position_id = p.position_id
    WHERE w.student_id = ?
    ORDER BY w.start_date DESC
");

$stmt->execute([$studentId]);
$workterms = $stmt->fetchAll();
function h($value) {
    return htmlspecialchars((string)$value);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Dashboard</title>

<link rel="stylesheet" href="../css/databaselogin.css">
    <style>
        body {
            display: block;
            padding: 30px;
        }

        .dashboard {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #2d6cdf;
            color: white;
        }

        button {
            padding: 10px;
            margin-bottom: 15px;
            cursor: pointer;
        }

        a {
            color: #2d6cdf;
        }
    </style>
</head>

<body>

<div class="dashboard">

    <h1>Student Dashboard</h1>

    <p>Welcome, <?= h($_SESSION["username"]) ?></p>

<a href="../dashboard.php">Back to Dashboard</a>
    <h2>Available Positions</h2>

    <form method="get">
        <button type="submit" name="location" value="all">
            All Positions
        </button>

        <button type="submit" name="location" value="local">
            St. John's Positions
        </button>
    </form>

    <table>
        <tr>
            <th>Position ID</th>
            <th>Job Title</th>
            <th>Company</th>
            <th>Location</th>
            <th>Salary</th>
        </tr>

        <?php foreach ($positions as $position): ?>

        <tr>
            <td><?= h($position["position_id"]) ?></td>
            <td><?= h($position["Job_Title"]) ?></td>
            <td><?= h($position["company_name"]) ?></td>
            <td><?= h($position["Location"]) ?></td>
            <td>
                $<?= number_format($position["Salary"], 2) ?>
            </td>
        </tr>

        <?php endforeach; ?>

        <?php if (empty($positions)): ?>
        <tr>
            <td colspan="5">No available positions.</td>
        </tr>
        <?php endif; ?>

    </table>

    <h2>Employer Contact Information</h2>

    <table>
        <tr>
            <th>Company</th>
            <th>Email</th>
            <th>Phone Number</th>
        </tr>

        <?php foreach ($employers as $employer): ?>

        <tr>
            <td><?= h($employer["company_name"]) ?></td>
            <td><?= h($employer["email_address"]) ?></td>
            <td><?= h($employer["phone_number"]) ?></td>
        </tr>

        <?php endforeach; ?>

    </table>

    <h2>My Work Terms</h2>

    <table>
        <tr>
            <th>Work Term ID</th>
            <th>Job Title</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Grade</th>
        </tr>
        <?php foreach ($workterms as $workterm): ?>

        <tr>
            <td><?= h($workterm["workterm_id"]) ?></td>
            <td><?= h($workterm["Job_Title"]) ?></td>
            <td><?= h($workterm["start_date"]) ?></td>
            <td><?= h($workterm["end_date"] ?? "Ongoing") ?></td>
            <td><?= h($workterm["grade"] ?? "Pending") ?></td>
        </tr>

        <?php endforeach; ?>

        <?php if (empty($workterms)): ?>
        <tr>
            <td colspan="5">No work terms found.</td>
        </tr>
        <?php endif; ?>

 </table>
</div>
</body>
</html>
