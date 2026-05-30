<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireStaff();

$employee_id = $_SESSION['employee_id'] ?? null;

// Если employee_id нет в сессии — перенаправляем на вход
if (!$employee_id) {
    die("Ошибка: Ваш аккаунт не привязан к сотруднику. Обратитесь к администратору.");
}

// Фильтры
$filter_date = $_GET['date'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// Только посещения, зарегистрированные этим сотрудником
$sql = "
    SELECT v.*, g.full_name as guest_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    WHERE v.employee_id = $employee_id AND DATE(v.visit_datetime) = '$filter_date'
";

if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $sql = "
        SELECT v.*, g.full_name as guest_name
        FROM visit v
        JOIN guest g ON v.guest_id = g.guest_id
        WHERE v.employee_id = $employee_id AND g.full_name LIKE '%$search_safe%'
        ORDER BY v.visit_datetime DESC
    ";
}

$visits = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои посещения - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <h1>Мои посещения</h1>
        <a href="create.php" class="btn">+ Записать посещение</a>
    </div>

    <div class="card">
        <form method="GET" style="display: flex; gap: 10px; margin-bottom: 20px;">
            <input type="date" name="date" value="<?= $filter_date ?>" style="flex: 1;">
            <button type="submit" class="btn" style="width:150px">Показать за день</button>
        </form>
        
        <form method="GET" style="display: flex; gap: 10px;">
            <input type="text" name="search" placeholder="Поиск по имени гостя..." value="<?= htmlspecialchars($search) ?>" style="flex: 1;">
            <button type="submit" class="btn" style="width:150px">Искать</button>
            <?php if ($search): ?>
                <a href="index.php" class="btn" style="width:150px; text-align: center">Сбросить</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <?php if (mysqli_num_rows($visits) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>Дата и время</th>
                        <th>Гость</th>
                        <th>Длительность</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($visit = mysqli_fetch_assoc($visits)): ?>
                        <tr>
                            <td><?= $visit['visit_datetime'] ?></td>
                            <td><?= htmlspecialchars($visit['guest_name']) ?></td>
                            <td><?= $visit['duration_minutes'] ?> мин</td>
                            <td>
                                <a href="view.php?id=<?= $visit['visit_id'] ?>" class="btn">Просмотр</a>
                                <a href="edit.php?id=<?= $visit['visit_id'] ?>" class="btn">Редактировать</a>
                                <a href="../fines/create.php?visit_id=<?= $visit['visit_id'] ?>" class="btn">Штраф</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет посещений за выбранный период</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>