<?php
require_once '../../config.php';

$filter_paid = $_GET['paid'] ?? ''; 

$sql = "
    SELECT f.*, g.full_name as guest_name, r.violation_name, r.fine_amount, v.visit_datetime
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

$unpaid_sum = mysqli_fetch_row(mysqli_query($conn, "
    SELECT SUM(r.fine_amount) 
    FROM fine f 
    JOIN rule r ON f.rule_id = r.rule_id 
    WHERE f.is_paid = 0
"))[0] ?? 0;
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
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
        <h1>Журнал штрафов</h1>
        <a href="create.php" class="btn">+ Наложить штраф</a>
    </div>

    <div class="stats">
        <div class="stat-card">
            <h3><?= number_format($unpaid_sum, 2) ?> ₽</h3>
            <p>Неоплаченных штрафов</p>
        </div>
    </div>

    <div class="card">
        <div style="margin-bottom: 1rem;">
            <a href="?paid=" class="btn <?= $filter_paid === '' ? 'btn:hover' : '' ?>">Все</a>
            <a href="?paid=0" class="btn <?= $filter_paid === '0' ? 'btn:hover' : '' ?>">Неоплаченные</a>
            <a href="?paid=1" class="btn <?= $filter_paid === '1' ? 'btn:hover' : '' ?>">Оплаченные</a>
        </div>

        <?php if (mysqli_num_rows($fines) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Гость</th>
                        <th>Нарушение</th>
                        <th>Сумма</th>
                        <th>Дата штрафа</th>
                        <th>Дата визита</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($fine = mysqli_fetch_assoc($fines)): ?>
                        <tr>
                            <td><?= $fine['fine_id'] ?></td>
                            <td><?= htmlspecialchars($fine['guest_name']) ?></td>
                            <td><?= htmlspecialchars($fine['violation_name']) ?></td>
                            <td><?= number_format($fine['fine_amount'], 2) ?></td>
                            <td><?= $fine['fine_datetime'] ?></td>
                            <td><?= $fine['visit_datetime'] ?></td>
                            <td>
                                <?php if ($fine['is_paid']): ?>
                                    <span style="color: green;">Оплачен</span>
                                <?php else: ?>
                                    <span style="color: red;">Не оплачен</span>
                                <?php endif; ?>
                            </td>
                            <td style="display: flex; flex-direction: column; gap: 5px; align-items:center">
                                <?php if (!$fine['is_paid']): ?>
                                    <a href="pay.php?id=<?= $fine['fine_id'] ?>" class="btn btn-success" onclick="return confirm('Отметить как оплаченный?')">Оплачен</a>
                                <?php endif; ?>
                                <a href="delete.php?id=<?= $fine['fine_id'] ?>" class="btn btn-danger" onclick="return confirm('Удалить штраф?')">Удалить</a>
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