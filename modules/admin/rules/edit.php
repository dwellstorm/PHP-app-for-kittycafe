<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$rule_id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM rule WHERE rule_id = ?");
mysqli_stmt_bind_param($stmt, "i", $rule_id);
mysqli_stmt_execute($stmt);
$rule = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$rule) {
    header("Location: index.php");
    exit;
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $violation_name = mysqli_real_escape_string($conn, $_POST['violation_name']);
    $fine_amount = (float)$_POST['fine_amount'];
    
    if (empty($violation_name) || $fine_amount <= 0) {
        $error = "Заполните все поля корректно";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE rule SET violation_name = ?, fine_amount = ? WHERE rule_id = ?");
        mysqli_stmt_bind_param($stmt, "sdi", $violation_name, $fine_amount, $rule_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Правило обновлено!";
            header("refresh:2;url=index.php");
        } else {
            $error = "Ошибка: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактировать правило - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <h1>Редактировать правило</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label><strong>Нарушение</strong></label>
                <input type="text" name="violation_name" value="<?= htmlspecialchars($rule['violation_name']) ?>" required style="width: 100%; padding: 8px;">
            </div>
            <div style="margin-top: 15px;">
                <label><strong>Сумма штрафа (₽)</strong></label>
                <input type="number" name="fine_amount" step="100" value="<?= $rule['fine_amount'] ?>" required style="width: 100%; padding: 8px;">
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