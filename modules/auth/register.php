<?php
session_start();
require_once '../../config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    
    if ($password !== $password_confirm) {
        $error = "Пароли не совпадают";
    } else {
        $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
            $error = "Этот email уже зарегистрирован";
        } else {
            $reg_date = date('Y-m-d');
            $stmt1 = mysqli_prepare($conn, "INSERT INTO guest (full_name, phone, registration_date) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt1, "sss", $full_name, $phone, $reg_date);
            
            if (mysqli_stmt_execute($stmt1)) {
                $guest_id = mysqli_insert_id($conn);
                
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt2 = mysqli_prepare($conn, "INSERT INTO users (guest_id, email, password_hash, role) VALUES (?, ?, ?, 'guest')");
                mysqli_stmt_bind_param($stmt2, "iss", $guest_id, $email, $password_hash);
                
                if (mysqli_stmt_execute($stmt2)) {
                    $success = "Регистрация успешна! Теперь вы можете войти.";
                    header("refresh:2;url=login.php");
                } else {
                    $error = "Ошибка при создании аккаунта";
                }
                mysqli_stmt_close($stmt2);
            } else {
                $error = "Ошибка при регистрации гостя";
            }
            mysqli_stmt_close($stmt1);
        }
        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<div class="container" style="max-width: 500px; margin-top: 50px;">
    <div class="card">
        <h1  style="text-align: center" >Регистрация в Котокафе</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div>
                <label  style="margin-right: 10px">ФИО</label>
                <input type="text" name="full_name" required>
            </div>
            <div>
                <label style="margin-right: 10px">Телефон</label>
                <input type="text" name="phone" required>
            </div>
            <div>
                <label style="margin-right: 10px">Email</label>
                <input type="email" name="email" required>
            </div>
            <div>
                <label style="margin-right: 10px">Пароль</label>
                <input type="password" name="password" required>
            </div>
            <div>
                <label style="margin-right: 10px">Подтвердите пароль</label>
                <input type="password" name="password_confirm" required>
            </div>
            <button type="submit" class="btn btn-success">Зарегистрироваться</button>
            <a href="login.php" class="btn"  style="text-align: center">Уже есть аккаунт? Войти</a>
        </form>
    </div>
</div>
</body>
</html>