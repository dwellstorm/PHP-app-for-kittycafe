<?php
require_once '../../config.php';

$id = (int)$_GET['id'];

$stmt = mysqli_prepare($conn, "SELECT * FROM cat WHERE cat_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$cat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$cat) {
    header("Location: index.php");
    exit;
}

$breeds = mysqli_query($conn, "SELECT * FROM breed");
$employees = mysqli_query($conn, "SELECT * FROM employee WHERE position = 'ухаживающий персонал'");

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $vet_passport = mysqli_real_escape_string($conn, $_POST['vet_passport_number']);
    $breed_id = (int)$_POST['breed_id'];
    $caretaker_id = $_POST['caretaker_employee_id'] ? (int)$_POST['caretaker_employee_id'] : null;
    
    if ($caretaker_id) {
        $stmt = mysqli_prepare($conn, "UPDATE cat SET name=?, vet_passport_number=?, breed_id=?, caretaker_employee_id=? WHERE cat_id=?");
        mysqli_stmt_bind_param($stmt, "ssiii", $name, $vet_passport, $breed_id, $caretaker_id, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE cat SET name=?, vet_passport_number=?, breed_id=?, caretaker_employee_id=NULL WHERE cat_id=?");
        mysqli_stmt_bind_param($stmt, "ssii", $name, $vet_passport, $breed_id, $id);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Кошка обновлена!";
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
    <h1>Редактировать кошку</h1>
    
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    
    <div class="card">
        <form method="POST">
            <div>
                <label>Имя кошки</label>
                <input type="text" name="name" value="<?= htmlspecialchars($cat['name']) ?>" required>
            </div>
            <div>
                <label>Номер ветпаспорта</label>
                <input type="text" name="vet_passport_number" value="<?= htmlspecialchars($cat['vet_passport_number']) ?>" required>
            </div>
            <div>
                <label>Порода</label>
                <select name="breed_id" required>
                    <?php while ($breed = mysqli_fetch_assoc($breeds)): ?>
                        <option value="<?= $breed['breed_id'] ?>" <?= $breed['breed_id'] == $cat['breed_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($breed['breed_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Ухаживающий сотрудник</label>
                <select name="caretaker_employee_id">
                    <option value="">Не назначен </option>
                    <?php while ($emp = mysqli_fetch_assoc($employees)): ?>
                        <option value="<?= $emp['employee_id'] ?>" <?= $emp['employee_id'] == $cat['caretaker_employee_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($emp['full_name']) ?>
                        </option>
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