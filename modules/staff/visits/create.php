<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireStaff();

$guests = mysqli_query($conn, "SELECT * FROM guest ORDER BY full_name");
$cats = mysqli_query($conn, "SELECT * FROM cat ORDER BY name");

// ID сотрудника из сессии (нужно добавить при входе)
$employee_id = $_SESSION['employee_id'] ?? 1; // Временное решение

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = (int)$_POST['guest_id'];
    $visit_datetime = $_POST['visit_datetime'];
    $duration = (int)$_POST['duration_minutes'];
    $selected_cats = $_POST['cats'] ?? [];
    
    mysqli_begin_transaction($conn);
    
    $stmt = mysqli_prepare($conn, "INSERT INTO visit (guest_id, employee_id, visit_datetime, duration_minutes) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iisi", $guest_id, $employee_id, $visit_datetime, $duration);
    
    if (mysqli_stmt_execute($stmt)) {
        $visit_id = mysqli_insert_id($conn);
        $ok = true;
        
        foreach ($selected_cats as $cat_id) {
            $stmt2 = mysqli_prepare($conn, "INSERT INTO interaction (visit_id, cat_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt2, "ii", $visit_id, $cat_id);
            if (!mysqli_stmt_execute($stmt2)) {
                $ok = false;
                break;
            }
            mysqli_stmt_close($stmt2);
        }
        
        if ($ok) {
            mysqli_commit($conn);
            $success = "Посещение зарегистрировано!";
            header("refresh:2;url=index.php");
        } else {
            mysqli_rollback($conn);
            $error = "Ошибка при добавлении кошек";
        }
    } else {
        mysqli_rollback($conn);
        $error = "Ошибка: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Запись посещения - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <h1>Записать посещение</h1>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label>Гость</label>
                <select name="guest_id" required>
                    <option value="">Выберите гостя</option>
                    <?php while ($guest = mysqli_fetch_assoc($guests)): ?>
                        <option value="<?= $guest['guest_id'] ?>"><?= htmlspecialchars($guest['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Дата и время</label>
                <input type="datetime-local" name="visit_datetime" required>
            </div>
            <div>
                <label>Длительность (минуты)</label>
                <input type="number" name="duration_minutes" value="60" required>
            </div>
            <div>
                <label>Кошки (можно выбрать несколько)</label>
                <select name="cats[]" multiple size="5">
                    <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                        <option value="<?= $cat['cat_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <small>Зажмите Ctrl для выбора нескольких</small>
            </div>
            <div class="buttons-create">
            <button type="submit" class="btn btn-success">Сохранить</button>
            <a href="index.php" class="btn">Отмена</a>
                    </div>
        </form>
    </div>
</div>
</body>
</html>