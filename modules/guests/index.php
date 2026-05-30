<?php
require_once '../../config.php';

$guests = mysqli_query($conn, "
    SELECT g.*, COUNT(v.visit_id) as visits_count
    FROM guest g
    LEFT JOIN visit v ON g.guest_id = v.guest_id
    GROUP BY g.guest_id
    ORDER BY g.registration_date DESC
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
        <h1>Управление гостями</h1>
        <a href="create.php" class="btn">+ Зарегистрировать гостя</a>
    </div>
    <div class="card">
        <table>
            <thead><tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Дата регистрации</th><th>Посещений</th><th>Действия</th></tr></thead>
            <tbody>
                <?php while ($guest = mysqli_fetch_assoc($guests)): ?>
                <tr>
                    <td><?= $guest['guest_id'] ?></td>
                    <td><?= htmlspecialchars($guest['full_name']) ?></td>
                    <td><?= htmlspecialchars($guest['phone']) ?></td>
                    <td><?= $guest['registration_date'] ?></td>
                    <td><?= $guest['visits_count'] ?></td>
                    <td>
                        <a href="edit.php?id=<?= $guest['guest_id'] ?>" class="btn">Редактировать</a>
                        <a href="delete.php?id=<?= $guest['guest_id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить?')">Удалить</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>