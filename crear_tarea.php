<?php
require_once 'config/database.php';
require_once 'models/Task.php';

$database = new Database();
$pdo = $database->getConnection();

$task = new Task($pdo);
$result = $task->setName('Nueva tarea de prueba')
              ->setDescription('Descripción de la tarea de prueba')
              ->setStatus(Task::STATUS_PENDING)
              ->setPriority(Task::PRIORITY_HIGH)
              ->setAssignedTo(2)
              ->setCreatedBy(1)
              ->insert();

if ($result['success']) {
    echo "Tarea creada con ID: " . $result['id'];
} else {
    echo "Error: " . $result['error'];
}