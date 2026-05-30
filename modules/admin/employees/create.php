<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    
    if (empty($full_name) || empty($position) || empty($email) || empty($password)) {
        $error = "Заполните все поля";
    } else {
        mysqli_begin_transaction($conn);
        
        $stmt1 = mysqli_prepare($conn, "INSERT INTO employee (full_name, position) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt1, "ss", $full_name, $position);
        
        if (mysqli_stmt_execute($stmt1)) {
            $employee_id = mysqli_insert_id($conn);
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = ($position === 'администратор') ? 'admin' : 'staff';
            
            $stmt2 = mysqli_prepare($conn, "INSERT INTO users (employee_id, email, password_hash, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, "isss", $employee_id, $email, $password_hash, $role);
            
            if (mysqli_stmt_execute($stmt2)) {
                mysqli_commit($conn);
                $success = "Сотрудник добавлен! Логин: $email, пароль: $password";
                header("refresh:3;url=index.php");
            } else {
                mysqli_rollback($conn);
                $error = "Ошибка при создании пользователя: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt2);
        } else {
            mysqli_rollback($conn);
            $error = "Ошибка при добавлении сотрудника: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt1);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить сотрудника - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <h1>+ Добавить сотрудника</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label><strong>ФИО</strong></label>
                <input type="text" name="full_name" required style="width: 100%; padding: 8px;">
            </div>
            <div style="margin-top: 15px;">
                <label><strong>Должность</strong></label>
                <select name="position" required style="width: 100%; padding: 8px;">
                    <option value="администратор">Администратор</option>
                    <option value="ухаживающий персонал">Ухаживающий персонал</option>
                    <option value="уборщик">Уборщик</option>
                </select>
            </div>
            <div style="margin-top: 15px;">
                <label><strong>Email (для входа)</strong></label>
                <input type="email" name="email" required style="width: 100%; padding: 8px;">
            </div>
            <div style="margin-top: 15px;">
                <label><strong>Пароль</strong></label>
                <input type="text" name="password" value="" required style="width: 100%; padding: 8px;">
            </div>
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-success">Добавить</button>
                <a href="index.php" class="btn">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>