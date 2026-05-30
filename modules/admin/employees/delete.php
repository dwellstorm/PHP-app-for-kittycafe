<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$employee_id = (int)$_GET['id'];

$current_employee_id = $_SESSION['employee_id'] ?? null;

if ($employee_id == $current_employee_id) {
    header("Location: index.php?error=Нельзя уволить самого себя");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT full_name, position FROM employee WHERE employee_id = ?");
mysqli_stmt_bind_param($stmt, "i", $employee_id);
mysqli_stmt_execute($stmt);
$employee = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$employee) {
    header("Location: index.php");
    exit;
}

$has_cats = false;
if ($employee['position'] == 'ухаживающий персонал') {
    $cats_check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM cat WHERE caretaker_employee_id = $employee_id");
    $cats_count = mysqli_fetch_assoc($cats_check)['cnt'];
    if ($cats_count > 0) {
        $has_cats = true;
        $error = "Нельзя уволить сотрудника, за которым закреплено $cats_count кошек. Сначала переназначьте кошек.";
    }
}

if (!$has_cats && isset($_GET['confirm'])) {
    mysqli_begin_transaction($conn);
    
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE employee_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $employee_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    $stmt = mysqli_prepare($conn, "DELETE FROM employee WHERE employee_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $employee_id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_commit($conn);
        header("Location: index.php?success=Сотрудник уволен");
    } else {
        mysqli_rollback($conn);
        header("Location: index.php?error=Ошибка при увольнении");
    }
    mysqli_stmt_close($stmt);
    exit;
}

if ($has_cats) {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Удаление сотрудника - Котокафе</title>
        <link rel="stylesheet" href="../../../assets/style.css">
    </head>
    <body>
    <?php include '../../../includes/navbar.php'; ?>
    <div class="container">
        <div class="alert alert-error">
            <h3>Нельзя удалить сотрудника</h3>
            <p><?= $error ?></p>
            <a href="index.php" class="btn">← Вернуться к списку</a>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление сотрудника - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div class="card" style="max-width: 500px; margin: 0 auto; text-align: center;">
        <h2>Подтверждение удаления</h2>
        <p>Вы действительно хотите удалить:</p>
        <p><strong><?= htmlspecialchars($employee['full_name']) ?></strong></p>
        <p><em>Должность: <?= htmlspecialchars($employee['position']) ?></em></p>
        <p style="color: red;">Это действие нельзя отменить!</p>
        
        <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
            <a href="?id=<?= $employee_id ?>&confirm=1" class="btn btn-danger">Удалить</a>
            <a href="index.php" class="btn">Отмена</a>
        </div>
    </div>
</div>
</body>
</html>