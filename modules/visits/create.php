<?php
require_once '../../config.php';
include '../../includes/auth.php';
requireAdmin();

$guests = mysqli_query($conn, "SELECT * FROM guest ORDER BY full_name");
$employees = mysqli_query($conn, "SELECT * FROM employee WHERE position = 'администратор'");
$cats = mysqli_query($conn, "SELECT * FROM cat ORDER BY name");

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = (int)$_POST['guest_id'];
    $employee_id = (int)$_POST['employee_id'];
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
            $cat_id = (int)$cat_id;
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
    <link rel="stylesheet" href="../../assets/style.css">
    <style>
        .cats-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .cat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #f9f5f0;
            border-radius: 20px;
            cursor: pointer;
        }
        .cat-item:hover {
            background: #e8ddd0;
        }
        .cat-item input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .cat-item label {
            cursor: pointer;
            margin: 0;
        }
    </style>
</head>
<body>
<?php include '../../includes/navbar.php'; ?>

<div class="container">
    <h1>+ Записать посещение</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label><strong>Гость</strong></label>
                <select name="guest_id" required style="width: 100%; padding: 8px;">
                    <option value="">Выберите гостя</option>
                    <?php while ($guest = mysqli_fetch_assoc($guests)): ?>
                        <option value="<?= $guest['guest_id'] ?>"><?= htmlspecialchars($guest['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Администратор</strong></label>
                <select name="employee_id" required style="width: 100%; padding: 8px;">
                    <?php while ($admin = mysqli_fetch_assoc($employees)): ?>
                        <option value="<?= $admin['employee_id'] ?>"><?= htmlspecialchars($admin['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Дата и время посещения</strong></label>
                <input type="datetime-local" name="visit_datetime" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Длительность (минуты)</strong></label>
                <input type="number" name="duration_minutes" value="60" required min="15" max="180" style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>С какими кошками взаимодействовал?</strong></label>
                <div class="cats-list">
                    <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                        <div class="cat-item">
                            <input type="checkbox" 
                                   name="cats[]" 
                                   value="<?= $cat['cat_id'] ?>"
                                   id="cat_<?= $cat['cat_id'] ?>">
                            <label for="cat_<?= $cat['cat_id'] ?>">
                                <?= htmlspecialchars($cat['name']) ?>
                            </label>
                        </div>
                    <?php endwhile; ?>
                </div>
                <small>Выберите всех кошек, с которыми взаимодействовал гость</small>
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