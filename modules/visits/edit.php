<?php
require_once '../../config.php';
include '../../includes/auth.php';
requireAdmin();

$visit_id = (int)$_GET['id'];
$referer = $_SERVER['HTTP_REFERER'] ?? '/kittycafe/modules/visits/index.php';

// Получаем данные посещения
$stmt = mysqli_prepare($conn, "
    SELECT v.*, g.full_name as guest_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    WHERE v.visit_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $visit_id);
mysqli_stmt_execute($stmt);
$visit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$visit) {
    die("Посещение не найдено");
}

// Список гостей
$guests = mysqli_query($conn, "SELECT * FROM guest ORDER BY full_name");

// ВСЕ сотрудники, которые могут регистрировать посещения (администраторы + ухаживающий персонал)
$employees = mysqli_query($conn, "
    SELECT * FROM employee 
    WHERE position IN ('администратор', 'ухаживающий персонал')
    ORDER BY position, full_name
");

// Список кошек
$cats = mysqli_query($conn, "SELECT * FROM cat ORDER BY name");

// Получаем текущих кошек на этом посещении
$selected_cats = [];
$cats_result = mysqli_query($conn, "SELECT cat_id FROM interaction WHERE visit_id = $visit_id");
while ($row = mysqli_fetch_assoc($cats_result)) {
    $selected_cats[] = $row['cat_id'];
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = (int)$_POST['guest_id'];
    $employee_id = (int)$_POST['employee_id'];
    $visit_datetime = $_POST['visit_datetime'];
    $duration = (int)$_POST['duration_minutes'];
    $selected_cats_new = $_POST['cats'] ?? [];
    
    mysqli_begin_transaction($conn);
    $ok = true;
    
    // Обновляем основную информацию о посещении
    $stmt = mysqli_prepare($conn, "UPDATE visit SET guest_id = ?, employee_id = ?, visit_datetime = ?, duration_minutes = ? WHERE visit_id = ?");
    mysqli_stmt_bind_param($stmt, "iisii", $guest_id, $employee_id, $visit_datetime, $duration, $visit_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        $ok = false;
        $error = "Ошибка обновления: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
    
    if ($ok) {
        // Удаляем старых кошек
        $stmt = mysqli_prepare($conn, "DELETE FROM interaction WHERE visit_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $visit_id);
        if (!mysqli_stmt_execute($stmt)) {
            $ok = false;
            $error = "Ошибка удаления кошек: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
    
    // Добавляем новых кошек
    if ($ok) {
        foreach ($selected_cats_new as $cat_id) {
            $cat_id = (int)$cat_id;
            $stmt = mysqli_prepare($conn, "INSERT INTO interaction (visit_id, cat_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ii", $visit_id, $cat_id);
            if (!mysqli_stmt_execute($stmt)) {
                $ok = false;
                $error = "Ошибка добавления кошек: " . mysqli_error($conn);
                break;
            }
            mysqli_stmt_close($stmt);
        }
    }
    
    if ($ok) {
        mysqli_commit($conn);
        $success = "Посещение обновлено!";
        header("refresh:2;url=view.php?id=$visit_id");
    } else {
        mysqli_rollback($conn);
    }
}

$visit_datetime_formatted = date('Y-m-d\TH:i', strtotime($visit['visit_datetime']));
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование посещения - Котокафе</title>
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
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Редактирование посещения</h1>
        <a href="<?= $referer ?>" class="btn">← Назад</a>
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
                <label><strong>Гость:</strong></label>
                <select name="guest_id" required style="width: 100%; padding: 8px;">
                    <?php while ($guest = mysqli_fetch_assoc($guests)): ?>
                        <option value="<?= $guest['guest_id'] ?>" <?= $guest['guest_id'] == $visit['guest_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($guest['full_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Сотрудник (кто регистрировал):</strong></label>
                <select name="employee_id" required style="width: 100%; padding: 8px;">
                    <?php while ($emp = mysqli_fetch_assoc($employees)): ?>
                        <option value="<?= $emp['employee_id'] ?>" <?= $emp['employee_id'] == $visit['employee_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($emp['full_name']) ?> (<?= $emp['position'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Дата и время:</strong></label>
                <input type="datetime-local" name="visit_datetime" value="<?= $visit_datetime_formatted ?>" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Длительность (минуты):</strong></label>
                <input type="number" name="duration_minutes" value="<?= $visit['duration_minutes'] ?>" required min="15" max="180" style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-top: 15px;">
                <label><strong>Кошки:</strong></label>
                <div class="cats-list">
                    <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                        <div class="cat-item">
                            <input type="checkbox" 
                                   name="cats[]" 
                                   value="<?= $cat['cat_id'] ?>"
                                   id="cat_<?= $cat['cat_id'] ?>"
                                   <?= in_array($cat['cat_id'], $selected_cats) ? 'checked' : '' ?>>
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
                <a href="<?= $referer ?>" class="btn">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>