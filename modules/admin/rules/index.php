<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$rules = mysqli_query($conn, "
    SELECT r.*, COUNT(f.fine_id) as used_count
    FROM rule r
    LEFT JOIN fine f ON r.rule_id = f.rule_id
    GROUP BY r.rule_id
    ORDER BY r.fine_amount
");
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Правила штрафов - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Правила штрафов</h1>
        <a href="create.php" class="btn">+ Добавить нарушение</a>
    </div>

    <div class="card">
        <p><strong>Внимание:</strong> Правила, которые уже использовались в штрафах, нельзя удалить (только редактировать).</p>
    </div>

    <div class="card">
        <?php if (mysqli_num_rows($rules) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Нарушение</th>
                        <th>Сумма штрафа</th>
                        <th>Использовано раз</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($rule = mysqli_fetch_assoc($rules)): ?>
                        <tr>
                            <td><?= $rule['rule_id'] ?></td>
                            <td><?= htmlspecialchars($rule['violation_name']) ?></td>
                            <td><?= number_format($rule['fine_amount'], 2) ?> ₽</p></td>
                            <td><?= $rule['used_count'] ?> шт.</p></td>
                            <td>
                                <a href="edit.php?id=<?= $rule['rule_id'] ?>" class="btn">Редактировать</a>
                                <?php if ($rule['used_count'] == 0): ?>
                                    <a href="delete.php?id=<?= $rule['rule_id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить правило?')">Удалить</a>
                                <?php else: ?>
                                    <span class="btn disabled" style="opacity:0.5; cursor:not-allowed;">Удалить</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет правил штрафов</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>