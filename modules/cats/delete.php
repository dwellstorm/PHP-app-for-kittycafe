<?php
require_once '../../config/database.php';

$id = (int)$_GET['id'];

if ($id) {
    $stmt = mysqli_prepare($conn, "DELETE FROM cat WHERE cat_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header("Location: index.php");
exit;