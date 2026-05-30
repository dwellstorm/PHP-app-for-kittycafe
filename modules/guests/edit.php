<?php
require_once '../../config.php';

$id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM guest WHERE guest_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$guest = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$guest) {
    header("Location: index.php");
    exit;
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $registration_date = $_POST['registration_date'];
    
    $stmt = mysqli_prepare($conn, "UPDATE guest SET full_name=?, phone=?, registration_date=? WHERE guest_id=?");
    mysqli_stmt_bind_param($stmt, "sssi", $full_name, $phone, $registration_date, $id);
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Данные гостя обновлены!";
        header("refresh:2;url=index.php");
    } else {
        $error = "Ошибка: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}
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
<div class="container">
    <h1>Редактировать гостя</h1>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label>ФИО</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($guest['full_name']) ?>" required>
            </div>
            <div>
                <label>Телефон</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($guest['phone']) ?>" required>
            </div>
            <div>
                <label>Дата регистрации</label>
                <input type="date" name="registration_date" value="<?= $guest['registration_date'] ?>" required>
            </div>
            <div class="buttons-create">
                <button type="submit" class="btn btn-success">Сохранить</button>
                <a href="index.php" class="btn">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>