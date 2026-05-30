<?php
require_once '../../config.php';

$id = (int)$_GET['id'];

if ($id) {

    $check = mysqli_prepare($conn, "SELECT COUNT(*) FROM visit WHERE guest_id = ?");
    mysqli_stmt_bind_param($check, "i", $id);
    mysqli_stmt_execute($check);
    $hasVisits = mysqli_fetch_row(mysqli_stmt_get_result($check))[0];
    mysqli_stmt_close($check);
    
    if ($hasVisits > 0) {

        $_SESSION['error'] = "Нельзя удалить гостя с посещениями. Сначала удалите его посещения.";
        header("Location: index.php");
        exit;
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM guest WHERE guest_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

header("Location: index.php");
exit;