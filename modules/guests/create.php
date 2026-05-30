<?php
require_once '../../config.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $reg_date = $_POST['registration_date'];
    
    $stmt = mysqli_prepare($conn, "INSERT INTO guest (full_name, phone, registration_date) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $full_name, $phone, $reg_date);
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Гость зарегистрирован!";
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
<?php include '../../includes/navbar.php'; ?>

<div class="container">
    <h1>Регистрация гостя</h1>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <div class="card">
        <form method="POST">
            <div><label style="margin-right: 5px">ФИО</label><input type="text" name="full_name" required></div>
            <div><label style="margin-right: 5px">Телефон</label><input type="text" name="phone" required></div>
            <div><label style="margin-right: 5px">Дата регистрации</label><input type="date" name="registration_date" required></div>
            <div class="buttons-create">
                <button type="submit" class="btn btn-success">Сохранить</button>
                <a href="index.php" class="btn">Отмена</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>