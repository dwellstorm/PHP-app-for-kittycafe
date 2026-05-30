<?php
require_once '../../config.php';

$cats = mysqli_query($conn, "
    SELECT c.*, b.breed_name, e.full_name as caretaker_name
    FROM cat c
    JOIN breed b ON c.breed_id = b.breed_id
    LEFT JOIN employee e ON c.caretaker_employee_id = e.employee_id
    ORDER BY c.cat_id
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
            <h1>Управление кошками</h1>
            <a href="create.php" class="btn">+ Добавить кошку</a>
        </div>
    
        <div class="card">
            <?php if (mysqli_num_rows($cats) > 0): ?>
                <table>
                    <thead><tr><th>ID</th><th>Имя</th><th>Порода</th><th>Ветпаспорт</th><th>Ухаживающий</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                            <tr>
                                <td><?= $cat['cat_id'] ?></td>
                                <td><?= htmlspecialchars($cat['name']) ?></td>
                                <td><?= htmlspecialchars($cat['breed_name']) ?></td>
                                <td><?= htmlspecialchars($cat['vet_passport_number']) ?></td>
                                <td><?= htmlspecialchars($cat['caretaker_name'] ?? '—') ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $cat['cat_id'] ?>" class="btn">Редактировать</a>
                                    <a href="delete.php?id=<?= $cat['cat_id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить кошку?')">Удалить</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Нет кошек</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>