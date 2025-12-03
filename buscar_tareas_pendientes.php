<?php
// Obtener todas las tareas pendientes
$filters = ['status' => Task::STATUS_PENDING];
$tasks = Task::allComplete($pdo, $filters);

foreach ($tasks as $task) {
    $taskArray = $task->toArrayComplete();
    echo "Tarea: " . $taskArray['name'] . "\n";
    echo "Asignada a: " . $taskArray['assignee']['full_name'] . "\n";
    echo "Estado: " . $taskArray['status_text'] . "\n\n";
}