<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireStaff();

// Запоминаем предыдущую страницу для возврата
$referer = $_SERVER['HTTP_REFERER'] ?? '/kittycafe/staff/fines/index.php';
$visit_id = (int)($_GET['visit_id'] ?? 0);
$rules = mysqli_query($conn, "SELECT * FROM rule");

// Если передан visit_id, получаем информацию о посещении
$visit_info = null;
if ($visit_id) {
    $stmt = mysqli_prepare($conn, "SELECT v.*, g.full_name FROM visit v JOIN guest g ON v.guest_id = g.guest_id WHERE v.visit_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $visit_id);
    mysqli_stmt_execute($stmt);
    $visit_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Получаем список всех посещений для выбора (если visit_id не передан)
$visits = mysqli_query($conn, "
    SELECT v.visit_id, g.full_name, v.visit_datetime
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    ORDER BY v.visit_datetime DESC
    LIMIT 50
");

$success = $error = '';

// Получаем уже существующие штрафы для этого посещения
$existing_fines = [];
if ($visit_id) {
    $existing_result = mysqli_query($conn, "SELECT rule_id, fine_id FROM fine WHERE visit_id = $visit_id");
    while ($row = mysqli_fetch_assoc($existing_result)) {
        $existing_fines[$row['rule_id']] = $row['fine_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $visit_id = (int)$_POST['visit_id'];
    $selected_rules = $_POST['rules'] ?? [];
    
    mysqli_begin_transaction($conn);
    $ok = true;
    $messages = [];
    
    // 1. Получаем текущие штрафы в базе
    $current_fines = [];
    $current_result = mysqli_query($conn, "SELECT rule_id, fine_id FROM fine WHERE visit_id = $visit_id");
    while ($row = mysqli_fetch_assoc($current_result)) {
        $current_fines[$row['rule_id']] = $row['fine_id'];
    }
    
    // 2. Добавляем новые штрафы (которых ещё нет)
    foreach ($selected_rules as $rule_id) {
        $rule_id = (int)$rule_id;
        
        if (!isset($current_fines[$rule_id])) {
            // Вызываем процедуру для добавления штрафа
            $stmt = mysqli_prepare($conn, "CALL apply_fine(?, ?, @result, @fine_id)");
            mysqli_stmt_bind_param($stmt, "ii", $visit_id, $rule_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            // Получаем результат
            $result = mysqli_query($conn, "SELECT @result as result, @fine_id as fine_id");
            $data = mysqli_fetch_assoc($result);
            
            if ($data['fine_id']) {
                $messages[] = $data['result'];
            } else {
                $ok = false;
                $error = $data['result'];
                break;
            }
        }
    }
    
    // 3. Удаляем штрафы, которые были сняты (галочку убрали)
    if ($ok) {
        foreach ($current_fines as $rule_id => $fine_id) {
            if (!in_array($rule_id, $selected_rules)) {
                $stmt = mysqli_prepare($conn, "DELETE FROM fine WHERE fine_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $fine_id);
                if (!mysqli_stmt_execute($stmt)) {
                    $ok = false;
                    $error = "Ошибка при удалении штрафа";
                    break;
                }
                mysqli_stmt_close($stmt);
                $messages[] = "Штраф снят";
            }
        }
    }
    
    if ($ok) {
        mysqli_commit($conn);
        $success = "Штрафы обновлены! " . implode(", ", $messages);
        header("refresh:2;url=" . $referer);
    } else {
        mysqli_rollback($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Наложение штрафов - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
    <style>
        .rules-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 10px;
        }
        .rule-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            background: #f9f5f0;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .rule-item:hover {
            background: #e8ddd0;
        }
        .rule-item input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .rule-item label {
            flex: 1;
            cursor: pointer;
            margin: 0;
        }
        .rule-price {
            color: #6b4c3a;
            font-weight: bold;
        }
        .visit-select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success, .alert-error {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Наложение штрафов</h1>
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
            <?php if ($visit_info): ?>
                <input type="hidden" name="visit_id" value="<?= $visit_id ?>">
                <div style="background: #e8ddd0; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <p><strong>Гость:</strong> <?= htmlspecialchars($visit_info['full_name']) ?></p>
                    <p><strong>Дата визита:</strong> <?= $visit_info['visit_datetime'] ?></p>
                </div>
            <?php else: ?>
                <div>
                    <label><strong>Выберите посещение:</strong></label>
                    <select name="visit_id" class="visit-select" required>
                        <option value="">Выберите посещение</option>
                        <?php while ($visit = mysqli_fetch_assoc($visits)): ?>
                            <option value="<?= $visit['visit_id'] ?>">
                                <?= htmlspecialchars($visit['full_name']) ?> — <?= $visit['visit_datetime'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <label><strong>Выберите нарушения:</strong></label>
            <div class="rules-list">
                <?php 
                mysqli_data_seek($rules, 0);
                while ($rule = mysqli_fetch_assoc($rules)): 
                    $is_checked = isset($existing_fines[$rule['rule_id']]);
                ?>
                    <div class="rule-item">
                        <input type="checkbox" 
                               name="rules[]" 
                               value="<?= $rule['rule_id'] ?>"
                               id="rule_<?= $rule['rule_id'] ?>"
                               <?= $is_checked ? 'checked' : '' ?>>
                        <label for="rule_<?= $rule['rule_id'] ?>">
                            <?= htmlspecialchars($rule['violation_name']) ?>
                        </label>
                        <span class="rule-price"><?= number_format($rule['fine_amount'], 2) ?> ₽</span>
                    </div>
                <?php endwhile; ?>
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