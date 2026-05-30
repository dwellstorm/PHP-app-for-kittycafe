 <?php
require_once '../../../config.php';
include '../../../includes/auth.php';
requireAdmin();

$rule_id = (int)$_GET['id'];

$check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM fine WHERE rule_id = $rule_id");
$used = mysqli_fetch_assoc($check)['cnt'];

if ($used == 0) {
    $stmt = mysqli_prepare($conn, "DELETE FROM rule WHERE rule_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $rule_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

header("Location: index.php");
exit;