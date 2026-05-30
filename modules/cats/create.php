<?php
require_once '../../config.php';

$breeds = mysqli_query($conn, "SELECT * FROM breed");
$employees = mysqli_query($conn, "SELECT * FROM employee WHERE position = 'ухаживающий персонал'");

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $vet_passport = mysqli_real_escape_string($conn, $_POST['vet_passport_number']);
    $breed_id = (int)$_POST['breed_id'];
    $caretaker_id = $_POST['caretaker_employee_id'] ? (int)$_POST['caretaker_employee_id'] : null;
    
    if ($caretaker_id) {
        $stmt = mysqli_prepare($conn, "INSERT INTO cat (name, vet_passport_number, breed_id, caretaker_employee_id) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssii", $name, $vet_passport, $breed_id, $caretaker_id);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO cat (name, vet_passport_number, breed_id, caretaker_employee_id) VALUES (?, ?, ?, NULL)");
        mysqli_stmt_bind_param($stmt, "ssi", $name, $vet_passport, $breed_id);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Кошка успешно добавлена!";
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
    <h1>+ Добавить кошку</h1>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div class="create_cat"><label>Имя кошки</label><input type="text" name="name" required></div>
            <div class="create_cat"><label>Номер ветпаспорта</label><input type="text" name="vet_passport_number" required></div>
            <div class="create_cat">
                <label>Порода</label>
                <select name="breed_id" required>
                    <option value="">Выберите породу</option>
                    <?php while ($breed = mysqli_fetch_assoc($breeds)): ?>
                        <option value="<?= $breed['breed_id'] ?>"><?= htmlspecialchars($breed['breed_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="create_cat">
                <label>Ухаживающий сотрудник</label>
                <select name="caretaker_employee_id">
                    <option value="">Не назначен</option>
                    <?php while ($emp = mysqli_fetch_assoc($employees)): ?>
                        <option value="<?= $emp['employee_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?></option>
                    <?php endwhile; ?>
                </select>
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