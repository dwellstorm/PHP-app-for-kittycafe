<?php
require_once '../../config.php';

$id = (int)$_GET['id'];

if ($id) {
    $stmt = mysqli_prepare($conn, "UPDATE fine SET is_paid = 1 WHERE fine_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header("Location: index.php");
exit;