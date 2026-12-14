<?php
 
session_start();

require_once __DIR__ . "/includes/connection.php";
$message = "";
 

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";
 
  // Find the user in the database.
    $sql = "SELECT * FROM users WHERE username = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);

    $user = $stmt->fetch();

    if ($user && password_verify(
        $password, $user["password_hash"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["user_role"];
        $_SESSION["student_id"] = $user["student_id"];
        $_SESSION["employer_id"] = $user["employer_id"];
        $_SESSION["coordinator_id"] =
            $user["co_op_coordinator_id"];
        header("Location: dashboard.php");
        exit;
    } else {
        $message = "Invalid username or password.";
    }
 
    
}
?>
<!--
This is the HTML, it references the databaselogin.css file for styling.
It is meant to look super simple. 
-->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
<link rel="stylesheet" href="css/databaselogin.css"></head>
<body>
 
    <form class="login-box" method="post" action="">
        <h1>Login</h1>
 
        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
 
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
 
        <button type="submit">Enter</button>
    </form>
 
</body>
</html>
 