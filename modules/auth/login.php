<?php
session_start();
require_once '../../config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['guest_id'] = $user['guest_id'];
        $_SESSION['employee_id'] = $user['employee_id']; 
        
        if ($user['role'] === 'admin') {
            header("Location: /kittycafe/index.php");
        } elseif ($user['role'] === 'staff') {
            if (!$user['employee_id']) {
                die("Ошибка: Ваш аккаунт сотрудника не привязан к профилю. Обратитесь к администратору.");
            }
            header("Location: /kittycafe/modules/staff/index.php");
        } else {
            header("Location: /kittycafe/modules/profile/index.php");
        }
        exit;
    } else {
        $error = "Неверный email или пароль";
    }
}
?>


<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход в Котокафе</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<div class="container" style="max-width: 400px; margin-top: 100px;">
    <div class="card" style="text-align: center">
        <h1>Вход в Котокафе</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div>
                <label style="margin-right: 20px">Email</label>
                <input type="email" name="email" required>
            </div>
            <div>
                <label style="margin-right: 7px">Пароль</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-success">Войти</button>
            <a href="register.php" class="btn">Регистрация</a>
        </form>
    </div>
</div>
</body>
</html>