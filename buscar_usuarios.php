<?php
$users = User::allActive($pdo);

foreach ($users as $user) {
    echo "ID: " . $user->getId() . " - " . $user->getFullName() . " (" . $user->getUsername() . ")\n";
}