<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$employees = mysqli_query($conn, "
    SELECT e.*, 
           COUNT(DISTINCT c.cat_id) as cats_count,
           COUNT(DISTINCT v.visit_id) as visits_count
    FROM employee e
    LEFT JOIN cat c ON e.employee_id = c.caretaker_employee_id
    LEFT JOIN visit v ON e.employee_id = v.employee_id
    GROUP BY e.employee_id
    ORDER BY e.position, e.full_name
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Сотрудники - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Сотрудники</h1>
        <a href="create.php" class="btn">+ Добавить сотрудника</a>
    </div>

    <div class="card">
        <?php if (mysqli_num_rows($employees) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ФИО</th>
                        <th>Должность</th>
                        <th>Кошек</th>
                        <th>Посещений</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($emp = mysqli_fetch_assoc($employees)): ?>
                        <tr>
                            <td><?= $emp['employee_id'] ?></td>
                            <td><?= htmlspecialchars($emp['full_name']) ?></td>
                            <td><?= htmlspecialchars($emp['position']) ?></td>
                            <td><?= $emp['cats_count'] ?> кошек</p></td>
                            <td><?= $emp['visits_count'] ?> посещений</p></td>
                            <td>
                                <a href="edit.php?id=<?= $emp['employee_id'] ?>" class="btn">Редактировать</a>
                                <a href="delete.php?id=<?= $emp['employee_id'] ?>" class="btn btn-danger" onclick="return confirm('Уволить сотрудника?')">Удалить</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет сотрудников</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>