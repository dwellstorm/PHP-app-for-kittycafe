<?php
require_once 'config.php';

$result = mysqli_query($conn, "SELECT COUNT(*) FROM cat");
$totalCats = mysqli_fetch_row($result)[0];

$result = mysqli_query($conn, "SELECT COUNT(*) FROM guest");
$totalGuests = mysqli_fetch_row($result)[0];

$result = mysqli_query($conn, "SELECT COUNT(*) FROM visit");
$totalVisits = mysqli_fetch_row($result)[0];

$result = mysqli_query($conn, "SELECT COUNT(*) FROM visit WHERE DATE(visit_datetime) = CURDATE()");
$visitsToday = mysqli_fetch_row($result)[0];

$recentVisits = mysqli_query($conn, "
    SELECT v.*, g.full_name, e.full_name as employee_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    JOIN employee e ON v.employee_id = e.employee_id
    ORDER BY v.visit_datetime DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Котокафе - Админ панель</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include './includes/navbar.php'; ?>
<div class="container" align="center">
    <h1>Добро пожаловать в админ-панель Котокафе</h1>
    
    <div class="stats">
        <div class="stat-card">
            <h3><?= $totalCats ?></h3>
            <p>Кошек</p>
        </div>
        <div class="stat-card">
            <h3><?= $totalGuests ?></h3>
            <p>Гостей</p>
        </div>
        <div class="stat-card">
            <h3><?= $totalVisits ?></h3>
            <p>Всего посещений</p>
        </div>
        <div class="stat-card">
            <h3><?= $visitsToday ?></h3>
            <p>Сегодня</p>
        </div>
    </div>

    <div class="card">
        <h2>Последние посещения</h2>
        <?php if (mysqli_num_rows($recentVisits) > 0): ?>
            <table>
                <thead>
                    <tr><th>Гость</th><th>Сотрудник</th><th>Дата и время</th><th>Длительность (мин)</th></tr>
                </thead>
                <tbody>
                    <?php while ($visit = mysqli_fetch_assoc($recentVisits)): ?>
                        <tr>
                            <td><?= htmlspecialchars($visit['full_name']) ?></td>
                            <td><?= htmlspecialchars($visit['employee_name']) ?></td>
                            <td><?= $visit['visit_datetime'] ?></td>
                            <td><?= $visit['duration_minutes'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет посещений</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>