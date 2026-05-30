<?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireStaff();

$visit_id = (int)$_GET['id'];
$referer = $_SERVER['HTTP_REFERER'] ?? '/kittycafe/modules/staff/visits/index.php';

// Данные посещения
$stmt = mysqli_prepare($conn, "
    SELECT v.*, g.full_name as guest_name, e.full_name as employee_name
    FROM visit v
    JOIN guest g ON v.guest_id = g.guest_id
    JOIN employee e ON v.employee_id = e.employee_id
    WHERE v.visit_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $visit_id);
mysqli_stmt_execute($stmt);
$visit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$visit) {
    die("Посещение не найдено");
}

// Кошки на посещении
$cats = mysqli_query($conn, "
    SELECT c.name, c.vet_passport_number, b.breed_name
    FROM interaction i
    JOIN cat c ON i.cat_id = c.cat_id
    JOIN breed b ON c.breed_id = b.breed_id
    WHERE i.visit_id = $visit_id
");

// Штрафы на посещении
$fines = mysqli_query($conn, "
    SELECT f.*, r.violation_name, r.fine_amount
    FROM fine f
    JOIN rule r ON f.rule_id = r.rule_id
    WHERE f.visit_id = $visit_id
");

$total_fines = 0;
$unpaid_fines = 0;
while ($fine = mysqli_fetch_assoc($fines)) {
    $total_fines += $fine['fine_amount'];
    if (!$fine['is_paid']) {
        $unpaid_fines += $fine['fine_amount'];
    }
}
mysqli_data_seek($fines, 0);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Просмотр посещения - Котокафе</title>
    <link rel="stylesheet" href="../../../assets/style.css">
</head>
<body>
<?php include '../../../includes/navbar.php'; ?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h1>Просмотр посещения</h1>
        <a href="<?= $referer ?>" class="btn">← Назад</a>
    </div>

    <div class="card">
         <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Информация о посещении</h2>
        <a href="./edit.php?id=<?= $visit_id ?>" class="btn">Редактировать</a>
</div>
        <p><strong>Гость:</strong> <?= htmlspecialchars($visit['guest_name']) ?></p>
        <p><strong>Дата и время:</strong> <?= $visit['visit_datetime'] ?></p>
        <p><strong>Длительность:</strong> <?= $visit['duration_minutes'] ?> минут</p>
        <p><strong>Зарегистрировал:</strong> <?= htmlspecialchars($visit['employee_name']) ?></p>
    </div>

    <div class="card">
        <h2>Кошки</h2>
        <?php if (mysqli_num_rows($cats) > 0): ?>
            <ul>
                <?php while ($cat = mysqli_fetch_assoc($cats)): ?>
                    <li><?= htmlspecialchars($cat['name']) ?> (<?= htmlspecialchars($cat['breed_name']) ?>) — паспорт: <?= $cat['vet_passport_number'] ?></li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>Нет записей о взаимодействии с кошками</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2>Штрафы</h2>
            <a href="../fines/create.php?visit_id=<?= $visit_id ?>" class="btn">Редактировать</a>
        </div>
        
        <?php if (mysqli_num_rows($fines) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse; margin-top: 15px;">
                <thead>
                    <tr><th>Дата</th><th>Нарушение</th><th>Сумма</th><th>Статус</th></tr>
                </thead>
                <tbody>
                    <?php while ($fine = mysqli_fetch_assoc($fines)): ?>
                        <tr>
                            <td><?= $fine['fine_datetime'] ?></td>
                            <td><?= htmlspecialchars($fine['violation_name']) ?></td>
                            <td><?= number_format($fine['fine_amount'], 2) ?> ₽</td>
                            <td>
                                <?php if ($fine['is_paid']): ?>
                                    <span style="color: green;">Оплачен</span>
                                <?php else: ?>
                                    <span style="color: red;">Не оплачен</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f0f0f0;">
                        <td colspan="2"><strong>Итого:</strong></td>
                        <td><strong><?= number_format($total_fines, 2) ?> ₽</strong></td>
                        <td>
                            <?php if ($unpaid_fines > 0): ?>
                                <span style="color: red;">Долг: <?= number_format($unpaid_fines, 2) ?> ₽</span>
                            <?php else: ?>
                                <span style="color: green;">Все штрафы оплачены</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <p>Нет штрафов</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>