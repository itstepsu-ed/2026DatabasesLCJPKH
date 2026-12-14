
<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "coordinator") {
    header("Location: databaselogin.php");
    exit;
}

require_once __DIR__ . "/../includes/connection.php";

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


function h($value) {
    return htmlspecialchars((string)$value);
}

// HTML tables.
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

// dropdown options.
function options($rows) {
    foreach ($rows as $row) {
        echo '<option value="' . h($row["id"]) . '">'
             . h($row["label"]) . '</option>';
    }
}

function token() {
    echo '<input type="hidden" name="csrf_token" value="'
         . h($_SESSION["csrf_token"]) . '">';
}

// process submitted forms.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
            throw new Exception("Invalid request.");
        }

        // Approve or Reject a position.
        if (isset($_POST["update_status"])) {
            $status = $_POST["status"];

            if (!in_array($status, ["Approved", "Rejected", "Pending"], true)) {
                throw new Exception("Invalid status.");
            }

            query("UPDATE positions SET status = ?
                   WHERE position_id = ? AND is_filled = FALSE",
                   [$status, $_POST["position_id"]]);

            $message = "Position status updated.";
        }

        // Update student records.
        if (isset($_POST["update_student"])) {
            $gpa = $_POST["gpa"];

            if (!is_numeric($gpa) || $gpa < 0 || $gpa > 4) {
                throw new Exception("GPA must be between 0 and 4.");
            }

            query("UPDATE student SET gpa = ?
                   WHERE student_id = ?", [$gpa, $_POST["student_id"]]);

            $message = "Student record updated.";
        }

        // Assign a work term to an student.
        if (isset($_POST["assign_workterm"])) {
            $start = $_POST["start_date"];
            $end = $_POST["end_date"] ?: null;

            if (!$start || ($end && $end < $start)) {
                throw new Exception("Invalid work term dates.");
            }

            $pdo->beginTransaction();

            $application = query("
                SELECT student_id, position_id FROM apply_to
                WHERE application_id = ?",
                [$_POST["application_id"]])->fetch();

            if (!$application) {
                throw new Exception("Application not found.");
            }

            $studentId = $application["student_id"];
            $positionId = $application["position_id"];

            query("SELECT student_id FROM student
                   WHERE student_id = ? FOR UPDATE", [$studentId]);

            $position = query("
                SELECT * FROM positions
                WHERE position_id = ? FOR UPDATE",
                [$positionId])->fetch();

            if (!$position || $position["is_filled"]
                || $position["status"] !== "Approved") {
                throw new Exception("Position is not available.");
            }

            // no overlapping work terms.
            $overlap = query("
                SELECT COUNT(*) FROM workterm
                WHERE student_id = ?
                AND start_date <= ?
                AND (end_date IS NULL OR end_date >= ?)",
                [$studentId, $end ?? "9999-12-31", $start])->fetchColumn();

            if ($overlap) {
                throw new Exception("Student already has an overlapping work term.");
            }

            $worktermId = query("
                SELECT COALESCE(MAX(workterm_id), 0) + 1
                FROM workterm")->fetchColumn();

            query("INSERT INTO workterm
                   (workterm_id, student_id, position_id, start_date, end_date)
                   VALUES (?, ?, ?, ?, ?)",
                   [$worktermId, $studentId, $positionId, $start, $end]);

            query("UPDATE positions SET is_filled = TRUE
                   WHERE position_id = ?", [$positionId]);

            query("UPDATE student SET workterm_status = TRUE
                   WHERE student_id = ?", [$studentId]);

            $pdo->commit();

            $message = "Work term assigned successfully.";
        }

        // work term grades.
        if (isset($_POST["update_grade"])) {
            $grade = filter_var($_POST["grade"], FILTER_VALIDATE_INT);

            if ($grade === false || $grade < 0 || $grade > 100) {
                throw new Exception("Grade must be between 0 and 100.");
            }

            query("UPDATE workterm SET grade = ?
                   WHERE workterm_id = ?", [$grade, $_POST["workterm_id"]]);

            $message = "Grade updated successfully.";
        }

        $_SESSION["message"] = $message;
    header("Location: ../databaselogin.php");        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e instanceof PDOException
            ? "Unable to save changes."
            : $e->getMessage();
    }
}

// Retrieve positions and their assigned coordinators.
$positions = query("
    SELECT p.position_id AS ID, p.Job_Title AS 'Job Title',
           e.company_name AS Employer, p.Location,
           c.name AS Coordinator, p.status AS Status,
           CASE WHEN p.is_filled THEN 'Yes' ELSE 'No' END AS Filled
    FROM positions p
    JOIN offer o ON p.position_id = o.position_id
    JOIN employer e ON o.employer_id = e.employer_id
    JOIN co_op_coordinator c
        ON p.co_op_coordinator_id = c.co_op_coordinator_id
")->fetchAll();

$positionOptions = query("
    SELECT position_id AS id, Job_Title AS label
    FROM positions WHERE is_filled = FALSE
")->fetchAll();

// Retrieve student records.
$students = query("
    SELECT student_id AS ID, Student_name AS Student, gpa AS GPA,
           CASE WHEN workterm_status THEN 'Yes' ELSE 'No' END AS Placed
    FROM student
")->fetchAll();

$studentOptions = query("
    SELECT student_id AS id, Student_name AS label FROM student
")->fetchAll();

// Retrieve applicants for available positions.
$applications = query("
    SELECT a.application_id AS id,
           CONCAT(s.Student_name, ' - ', p.Job_Title) AS label
    FROM apply_to a
    JOIN student s ON a.student_id = s.student_id
    JOIN positions p ON a.position_id = p.position_id
    WHERE p.status = 'Approved' AND p.is_filled = FALSE
")->fetchAll();

// Retrieve work terms.
$workterms = query("
    SELECT w.workterm_id AS ID, s.Student_name AS Student,
           p.Job_Title AS 'Job Title', w.start_date AS 'Start Date',
           w.end_date AS 'End Date', w.grade AS Grade
    FROM workterm w
    JOIN student s ON w.student_id = s.student_id
    JOIN positions p ON w.position_id = p.position_id
")->fetchAll();

$worktermOptions = query("
    SELECT w.workterm_id AS id,
           CONCAT(s.Student_name, ' - ', p.Job_Title) AS label
    FROM workterm w
    JOIN student s ON w.student_id = s.student_id
    JOIN positions p ON w.position_id = p.position_id
")->fetchAll();

// Report 1: Positions per employer.
$employerReport = query("
    SELECT e.company_name AS Employer,
           COUNT(o.position_id) AS 'Total Positions'
    FROM employer e
    LEFT JOIN offer o ON e.employer_id = o.employer_id
    GROUP BY e.employer_id, e.company_name
")->fetchAll();

// Report 2: Student placement rate.
$studentReport = query("
    SELECT COUNT(*) AS 'Total Students',
           COALESCE(SUM(workterm_status), 0) AS 'Placed Students',
           ROUND(100.0 * SUM(workterm_status) /
                 NULLIF(COUNT(*), 0), 2) AS 'Placement Rate (%)'
    FROM student
")->fetchAll();

// Report 3: Work term completion rate.
$worktermReport = query("
    SELECT COUNT(*) AS 'Total Work Terms',
           COUNT(grade) AS Completed,
           ROUND(100.0 * COUNT(grade) /
                 NULLIF(COUNT(*), 0), 2) AS 'Completion Rate (%)'
    FROM workterm
")->fetchAll();

// Report 4: Filled and unfilled positions.
$positionReport = query("
    SELECT COUNT(*) AS 'Total Positions',
           COALESCE(SUM(is_filled = TRUE), 0) AS Filled,
           COALESCE(SUM(is_filled = FALSE), 0) AS Unfilled
    FROM positions
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coordinator Dashboard</title>
    <link rel="stylesheet" href="../css/databaselogin.css">
    <style>
        body { display: block; padding: 30px; }
        .dashboard { max-width: 1100px; margin: auto;
                     background: white; padding: 25px; border-radius: 8px; }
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

    <h1>Coordinator Dashboard</h1>
    <p>Welcome, <?= h($_SESSION["username"]) ?></p>
    <a href="../dashboard.php">Back to Dashboard</a>
    <p><?= h($message) ?></p>

    <h2>Manage Positions</h2>
    <?php showTable($positions); ?>

    <form method="post">
        <?php token(); ?>

        <label>Select Position</label>
        <select name="position_id" required>
            <?php options($positionOptions); ?>
        </select>

        <label>Approval Status</label>
        <select name="status">
            <option>Approved</option>
            <option>Rejected</option>
            <option>Pending</option>
        </select>

        <button name="update_status">Update Status</button>
    </form>

    <h2>Manage Student Records</h2>
    <?php showTable($students); ?>

    <form method="post">
        <?php token(); ?>

        <label>Select Student</label>
        <select name="student_id" required>
            <?php options($studentOptions); ?>
        </select>

        <label>New GPA</label>
        <input type="number" name="gpa"
               min="0" max="4" step="0.01" required>

        <button name="update_student">Update Student</button>
    </form>

    <h2>Assign Work Term</h2>

    <form method="post">
        <?php token(); ?>

        <label>Select Applicant and Position</label>
        <select name="application_id" required>
            <?php options($applications); ?>
        </select>

        <label>Start Date</label>
        <input type="date" name="start_date" required>

        <label>End Date</label>
        <input type="date" name="end_date">

        <button name="assign_workterm">Assign Work Term</button>
    </form>

    <h2>Work Term Records and Grades</h2>
    <?php showTable($workterms); ?>

    <form method="post">
        <?php token(); ?>

        <label>Select Work Term</label>
        <select name="workterm_id" required>
            <?php options($worktermOptions); ?>
        </select>

        <label>Grade</label>
        <input type="number" name="grade"
               min="0" max="100" required>

        <button name="update_grade">Update Grade</button>
    </form>

    <h2>Statistical Reports</h2>

    <h3>Positions Per Employer</h3>
    <?php showTable($employerReport); ?>

    <h3>Student Placement Rate</h3>
    <?php showTable($studentReport); ?>

    <h3>Work Term Completion Rate</h3>
    <?php showTable($worktermReport); ?>

    <h3>Filled and Unfilled Positions</h3>
    <?php showTable($positionReport); ?>

</div>
</body>
</html>
