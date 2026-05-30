<?php
require_once '../../config.php';
include '../../includes/auth.php';

requireLogin();

if (getUserRole() !== 'guest') {
    header("Location: /kittycafe/index.php");
    exit;
}

$guest_id = getGuestId();

if (empty($guest_id)) {
    die("Ошибка: Ваш аккаунт не привязан к профилю гостя. Обратитесь к администратору.");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM guest WHERE guest_id = ?");
mysqli_stmt_bind_param($stmt, "i", $guest_id);
mysqli_stmt_execute($stmt);
$guest = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$guest) {
    die("Ошибка: Профиль гостя не найден.");
}

$stmt = mysqli_prepare($conn, "SELECT visit_id, visit_datetime, duration_minutes FROM visit WHERE guest_id = ? ORDER BY visit_datetime DESC");
mysqli_stmt_bind_param($stmt, "i", $guest_id);
mysqli_stmt_execute($stmt);
$visits = mysqli_stmt_get_result($stmt);

$result = mysqli_query($conn, "SELECT get_guest_debt($guest_id) as debt");
$debt_data = mysqli_fetch_assoc($result);
$total_debt = $debt_data['debt'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой профиль - Котокафе</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<?php include '../../includes/navbar_guest.php'; ?>

<div class="container">
    <h1>Мой профиль</h1>
    <p style="margin-bottom: 10px">Добро пожаловать, <?= htmlspecialchars($guest['full_name']) ?>!</p>
    
    <div class="stats">
        <div class="stat-card">
            <h3><?= mysqli_num_rows($visits) ?></h3>
            <p>Посещений</p>
        </div>
        <div class="stat-card">
            <h3><?= number_format($total_debt, 2) ?> ₽</h3>
            <p>Текущий долг</p>
        </div>
    </div>

    <div class="card">
        <h2>Мои посещения</h2>
        <?php if (mysqli_num_rows($visits) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr><th>Дата</th><th>Длительность</th><th>Кошки</th><th>Штрафы</th></tr>
                </thead>
                <tbody>
                    <?php while ($visit = mysqli_fetch_assoc($visits)): 
                        $stmt2 = mysqli_prepare($conn, "
                            SELECT GROUP_CONCAT(c.name SEPARATOR ', ') as cats 
                            FROM interaction i 
                            JOIN cat c ON i.cat_id = c.cat_id 
                            WHERE i.visit_id = ?
                        ");
                        mysqli_stmt_bind_param($stmt2, "i", $visit['visit_id']);
                        mysqli_stmt_execute($stmt2);
                        $cats_result = mysqli_stmt_get_result($stmt2);
                        $cats_row = mysqli_fetch_assoc($cats_result);
                        $cats = $cats_row['cats'] ?? '—';
                        mysqli_stmt_close($stmt2);
                        
                        $stmt2 = mysqli_prepare($conn, "
                            SELECT COALESCE(SUM(r.fine_amount), 0) as total,
                                   COALESCE(SUM(CASE WHEN f.is_paid = 0 THEN r.fine_amount ELSE 0 END), 0) as unpaid
                            FROM fine f
                            JOIN rule r ON f.rule_id = r.rule_id
                            WHERE f.visit_id = ?
                        ");
                        mysqli_stmt_bind_param($stmt2, "i", $visit['visit_id']);
                        mysqli_stmt_execute($stmt2);
                        $fines_result = mysqli_stmt_get_result($stmt2);
                        $fines_row = mysqli_fetch_assoc($fines_result);
                        $total_fines = $fines_row['total'];
                        $unpaid_fines = $fines_row['unpaid'];
                        mysqli_stmt_close($stmt2);
                    ?>
                        <tr>
                            <td><?= $visit['visit_datetime'] ?></td>
                            <td><?= $visit['duration_minutes'] ?> мин</td>
                            <td><?= htmlspecialchars($cats) ?></td>
                            <td>
                                <?php if ($total_fines > 0): ?>
                                    <?= number_format($total_fines, 2) ?> ₽
                                    <?php if ($unpaid_fines > 0): ?>
                                        <span style="color: red;">(долг: <?= number_format($unpaid_fines, 2) ?> ₽)</span>
                                    <?php else: ?>
                                        <span style="color: green;">(оплачены)</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У вас пока нет посещений</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Мои штрафы</h2>
        <?php
        $stmt = mysqli_prepare($conn, "
            SELECT f.*, r.violation_name, r.fine_amount
            FROM fine f
            JOIN visit v ON f.visit_id = v.visit_id
            JOIN rule r ON f.rule_id = r.rule_id
            WHERE v.guest_id = ?
            ORDER BY f.fine_datetime DESC
        ");
        mysqli_stmt_bind_param($stmt, "i", $guest_id);
        mysqli_stmt_execute($stmt);
        $fines = mysqli_stmt_get_result($stmt);
        ?>
        <?php if (mysqli_num_rows($fines) > 0): ?>
            <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse: collapse;">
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
            </table>
        <?php else: ?>
            <p>У вас нет штрафов</p>
        <?php endif; ?>
        <?php mysqli_stmt_close($stmt); ?>
    </div>
</div>
</body>
</html>