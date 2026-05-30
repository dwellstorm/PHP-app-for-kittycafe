<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$employee_id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM employee WHERE employee_id = ?");
mysqli_stmt_bind_param($stmt, "i", $employee_id);
mysqli_stmt_execute($stmt);
$employee = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$employee) {
    header("Location: index.php");
    exit;
}

$user_stmt = mysqli_prepare($conn, "SELECT user_id, email, role FROM users WHERE employee_id = ?");
mysqli_stmt_bind_param($user_stmt, "i", $employee_id);
mysqli_stmt_execute($user_stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));
mysqli_stmt_close($user_stmt);

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $new_password = $_POST['new_password'] ?? '';
    
    if (empty($full_name) || empty($position) || empty($email)) {
        $error = "Заполните все обязательные поля";
    } else {
        mysqli_begin_transaction($conn);
        
        $stmt = mysqli_prepare($conn, "UPDATE employee SET full_name = ?, position = ? WHERE employee_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $full_name, $position, $employee_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $ok = true;
            
            if ($user) {
                $stmt2 = mysqli_prepare($conn, "UPDATE users SET email = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt2, "si", $email, $user['user_id']);
                
                if (!mysqli_stmt_execute($stmt2)) {
                    $ok = false;
                    $error = "Ошибка обновления email: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt2);
            }
            
            if ($ok && !empty($new_password)) {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt3 = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE employee_id = ?");
                mysqli_stmt_bind_param($stmt3, "si", $password_hash, $employee_id);
                
                if (!mysqli_stmt_execute($stmt3)) {
                    $ok = false;
                    $error = "Ошибка обновления пароля: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt3);
            }
            
            if ($ok) {
                mysqli_commit($conn);
                $success = "Данные сотрудника обновлены!";
                header("refresh:2;url=index.php");
            } else {
                mysqli_rollback($conn);
            }
        } else {
            mysqli_rollback($conn);
            $error = "Ошибка обновления: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование сотрудника - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Редактирование сотрудника</h1>
        <a href="index.php" class="btn">← Назад</a>
    </div>
    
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
                <input type="text" name="full_name" value="<?= htmlspecialchars($employee['full_name']) ?>" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Должность</strong></label>
                <select name="position" required style="width: 100%; padding: 8px;">
                    <option value="администратор" <?= $employee['position'] == 'администратор' ? 'selected' : '' ?>>Администратор</option>
                    <option value="ухаживающий персонал" <?= $employee['position'] == 'ухаживающий персонал' ? 'selected' : '' ?>>Ухаживающий персонал</option>
                    <option value="уборщик" <?= $employee['position'] == 'уборщик' ? 'selected' : '' ?>>Уборщик</option>
                </select>
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Email (для входа)</strong></label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Новый пароль (оставьте пустым, чтобы не менять)</strong></label>
                <input type="text" name="new_password" placeholder="Минимум 6 символов" style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-success">Сохранить</button>
                <a href="index.php" class="btn">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>