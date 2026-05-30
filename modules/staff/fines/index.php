<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireStaff();

$filter_paid = $_GET['paid'] ?? '';

$sql = "
    SELECT f.*, g.full_name as guest_name, r.violation_name, r.fine_amount, v.visit_datetime, v.visit_id
    FROM fine f
    JOIN visit v ON f.visit_id = v.visit_id
    JOIN guest g ON v.guest_id = g.guest_id
    JOIN rule r ON f.rule_id = r.rule_id
";

if ($filter_paid !== '') {
    $sql .= " WHERE f.is_paid = " . (int)$filter_paid;
}

$sql .= " ORDER BY f.fine_datetime DESC";

$fines = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Штрафы - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <h1>Журнал штрафов</h1>
        <a href="create.php" class="btn">+ Наложить штраф</a>
    </div>

    <div class="card">
        <div style="margin-bottom: 1rem;">
            <a href="?paid=" class="btn <?= $filter_paid === '' ? 'btn-success' : '' ?>">Все</a>
            <a href="?paid=0" class="btn <?= $filter_paid === '0' ? 'btn-success' : '' ?>">Неоплаченные</a>
            <a href="?paid=1" class="btn <?= $filter_paid === '1' ? 'btn-success' : '' ?>">Оплаченные</a>
        </div>

        <?php if (mysqli_num_rows($fines) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th>Дата штрафа</th>
                        <th>Гость</th>
                        <th>Нарушение</th>
                        <th>Сумма</th>
                        <th>Дата визита</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fine = mysqli_fetch_assoc($fines)): ?>
                        <tr>
                            <td><?= $fine['fine_datetime'] ?></td>
                            <td><?= htmlspecialchars($fine['guest_name']) ?></td>
                            <td><?= htmlspecialchars($fine['violation_name']) ?></td>
                            <td><?= number_format($fine['fine_amount'], 2) ?> ₽</td>
                            <td><?= $fine['visit_datetime'] ?></td>
                            <td>
                                <?php if ($fine['is_paid']): ?>
                                    <span style="color: green;">Оплачен</span>
                                <?php else: ?>
                                    <span style="color: red;">Не оплачен</span>
                                <?php endif; ?>
                            </td>
                            <td style="width: 260px">
                                <?php if (!$fine['is_paid']): ?>
                                    <a href="pay.php?id=<?= $fine['fine_id'] ?>" class="btn btn-success" onclick="return confirm('Отметить оплату?')">Оплачен</a>
                                <?php endif; ?>
                                <a href="create.php?visit_id=<?= $fine['visit_id'] ?>" class="btn">Редактировать</a>
                             </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет штрафов</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>