
<?php

session_start();

// wont allow users to access the page without logging in.
if (!isset($_SESSION["user_id"])) {
    header("Location: databaselogin.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["logout"])) {

    session_unset();
    session_destroy();

    header("Location: databaselogin.php");
    exit;
}

$username = $_SESSION["username"];
$role = $_SESSION["role"];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>

<link rel="stylesheet" href="css/databaselogin.css"></head>

<body>

    <div class="login-box">

        <h1><?= htmlspecialchars(ucfirst($role)) ?> Dashboard</h1>

        <p>Welcome, <?= htmlspecialchars($username) ?>!</p>

        <p>You are successfully logged in.</p>


        <?php if ($role === "student"): ?>

<form action="student/student.php" method="get">
            <button type="submit">
            Student Services
        </button>
    </form>
    <br>

<?php endif; ?>

<?php if ($role === "employer"): ?>

<form action="employer/employer.php" method="get">
        <button type="submit">Employer Services</button>
    </form>
    <br>

<?php endif; ?>

<?php if ($role === "coordinator"): ?>

<form action="coordinator/coordinator.php" method="get">
      <button type="submit">Coordinator Services</button>
    </form>
    <br>

<?php endif; ?>

        <form method="post">
            <button type="submit" name="logout">
                Log Out
            </button>
        </form>
    </div>
</body>
</html>
