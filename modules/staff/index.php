<?php
require_once '../../config.php';
include '../../includes/auth.php';

requireStaff();

$employee_id = $_SESSION['employee_id'] ?? null;

if (!$employee_id) {
    die("Ошибка: Ваш аккаунт не привязан к сотруднику. Обратитесь к администратору.");
}

// Статистика за сегодня
$today = date('Y-m-d');
$stats = [];

// Мои посещения сегодня
$result = mysqli_query($conn, "SELECT COUNT(*) FROM visit WHERE employee_id = $employee_id AND DATE(visit_datetime) = '$today'");
$stats['my_visits_today'] = mysqli_fetch_row($result)[0];

// Сегодняшние штрафы (по моим посещениям)
$result = mysqli_query($conn, "SELECT COUNT(*), COALESCE(SUM(r.fine_amount), 0) 
                                FROM fine f 
                                JOIN visit v ON f.visit_id = v.visit_id
                                JOIN rule r ON f.rule_id = r.rule_id 
                                WHERE v.employee_id = $employee_id AND DATE(f.fine_datetime) = '$today'");
$row = mysqli_fetch_row($result);
$stats['my_fines_today'] = $row[0] ?? 0;
$stats['my_fines_sum_today'] = $row[1] ?? 0;

// Неоплаченные штрафы по моим посещениям
$result = mysqli_query($conn, "SELECT COALESCE(SUM(r.fine_amount), 0) 
                                FROM fine f 
                                JOIN visit v ON f.visit_id = v.visit_id
                                JOIN rule r ON f.rule_id = r.rule_id 
                                WHERE v.employee_id = $employee_id AND f.is_paid = 0");
$stats['my_unpaid_total'] = mysqli_fetch_row($result)[0] ?? 0;

// Последние 5 моих посещений
$recent_visits = mysqli_query($conn, "
    SELECT v.*, g.full_name as guest_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    WHERE v.employee_id = $employee_id
    ORDER BY v.visit_datetime DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель сотрудника - Котокафе</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<?php include '../../includes/navbar.php'; ?>

<div class="container">
    <h1>Панель сотрудника</h1>
    <p style="margin-bottom: 10px">Добро пожаловать в рабочую панель!</p>
    
    <div class="stats">
        <div class="stat-card">
            <h3><?= $stats['my_visits_today'] ?></h3>
            <p>Моих посещений сегодня</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['my_fines_today'] ?></h3>
            <p>Штрафов сегодня</p>
            <small><?= number_format($stats['my_fines_sum_today'], 2) ?> ₽</small>
        </div>
        <div class="stat-card">
            <h3><?= number_format($stats['my_unpaid_total'], 2) ?> ₽</h3>
            <p>Неоплаченных штрафов</p>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Мои последние посещения</h2>
            <a href="./visits/create.php" class="btn">+ Записать посещение</a>
        </div>
        
        <?php if (mysqli_num_rows($recent_visits) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse; margin-top: 15px;">
                <thead>
                    <tr>
                        <th>Дата и время</th>
                        <th>Гость</th>
                        <th>Длительность</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($visit = mysqli_fetch_assoc($recent_visits)): ?>
                        <tr>
                            <td><?= $visit['visit_datetime'] ?></td>
                            <td><?= htmlspecialchars($visit['guest_name']) ?></td>
                            <td><?= $visit['duration_minutes'] ?> мин</p></td>
                            <td>
                                <a href="visits/view.php?id=<?= $visit['visit_id'] ?>" class="btn">Просмотр</a>
                                <a href="visits/edit.php?id=<?= $visit['visit_id'] ?>" class="btn">Редактировать</a>
                                <a href="fines/create.php?visit_id=<?= $visit['visit_id'] ?>" class="btn">Штраф</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У вас пока нет посещений</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>