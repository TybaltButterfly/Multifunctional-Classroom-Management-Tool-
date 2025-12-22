<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if ($password === '') {
        echo "Password cannot be empty.";
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    echo "<h3>Hashed Password:</h3>";
    echo "<pre>{$hashedPassword}</pre>";
}
?>

<form method="POST">
    <label>Enter Password:</label><br>
    <input type="password" name="password" required>
    <br><br>
    <button type="submit">Generate Hash</button>
</form>
