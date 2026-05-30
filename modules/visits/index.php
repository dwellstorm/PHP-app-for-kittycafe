<?php
require_once '../../config.php';
include '../../includes/auth.php';
requireAdmin();

$visits = mysqli_query($conn, "
    SELECT v.*, g.full_name as guest_name, e.full_name as employee_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    JOIN employee e ON v.employee_id = e.employee_id
    ORDER BY v.visit_datetime DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Котокафе - Админ панель</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<?php include '../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Посещения</h1>
        <a href="create.php" class="btn">+ Записать посещение</a>
    </div>
    <div class="card">
        <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Гость</th>
                    <th>Регистратор</th>
                    <th>Дата и время</th>
                    <th>Длительность</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($visit = mysqli_fetch_assoc($visits)): ?>
                <tr>
                    <td><?= $visit['visit_id'] ?></td>
                    <td><?= htmlspecialchars($visit['guest_name']) ?></td>
                    <td><?= htmlspecialchars($visit['employee_name']) ?></td>
                    <td><?= $visit['visit_datetime'] ?></td>
                    <td><?= $visit['duration_minutes'] ?> мин</p></td>
                    <td style="width: 370px">
                        <a href="view.php?id=<?= $visit['visit_id'] ?>" class="btn">Просмотр</a>
                        <a href="edit.php?id=<?= $visit['visit_id'] ?>" class="btn">Редактировать</a>
                        <a href="delete.php?id=<?= $visit['visit_id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить посещение? Все связанные штрафы и взаимодействия будут удалены.')">Удалить</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>