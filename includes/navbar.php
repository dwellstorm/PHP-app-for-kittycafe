<?php
require_once __DIR__ . '/auth.php';

$role = getUserRole();
?>

<nav class="navbar">
    <?php if ($role === 'admin'): ?>
        <a href="/kittycafe_github/index.php">Домашняя страница</a>
        <a href="/kittycafe_github/modules/cats/index.php">Кошки</a>
        <a href="/kittycafe_github/modules/admin/employees/index.php">Сотрудники</a>
        <a href="/kittycafe_github/modules/guests/index.php">Гости</a>
        <a href="/kittycafe_github/modules/admin/rules/index.php">Правила</a>
        <a href="/kittycafe_github/modules/visits/index.php">Посещения</a>
        <a href="/kittycafe_github/modules/fines/index.php">Штрафы</a>
        <a href="/kittycafe_github/modules/auth/logout.php">Выйти</a>
    <?php elseif ($role === 'staff'): ?>
        <a href="/kittycafe_github/modules/staff/index.php">Рабочий стол</a>
        <a href="/kittycafe_github/modules/staff/visits/index.php">Посещения</a>
        <a href="/kittycafe_github/modules/staff/fines/index.php">Штрафы</a>
        <a href="/kittycafe_github/modules/auth/logout.php">Выйти</a>
    <?php else: ?>
\        <a href="/kittycafe_github/modules/profile/index.php">Мой профиль</a>
        <a href="/kittycafe_github/modules/auth/logout.php">Выйти</a>
    <?php endif; ?>
</nav>