<?php
$task = Task::find($pdo, 1);

if ($task) {
    $result = $task->setName('Nombre actualizado')
                  ->setStatus(Task::STATUS_IN_PROGRESS)
                  ->setAssignedTo(3)
                  ->update();
    
    if ($result['success']) {
        echo "Tarea actualizada exitosamente";
    } else {
        echo "Error: " . $result['error'];
    }
}