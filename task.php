<?php
/**
 * Modelo Task para operaciones CRUD con tareas
 * Adaptado a la estructura: users y task
 */

class Task {
    private $db;
    private $id;
    private $name;
    private $description;
    private $status;
    private $priority;
    private $assigned_to;
    private $created_by;
    private $created_at;
    
    // Constantes para estados y prioridades
    const STATUS_PENDING = 'pending';
    const STATUS_IN_PROGRESS = 'in-progress';
    const STATUS_COMPLETED = 'completed';
    
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    
    public function __construct($pdo = null) {
        if ($pdo) {
            $this->db = $pdo;
        }
    }
    
    /**
     * Establecer conexión a la base de datos
     */
    public function setConnection($pdo) {
        $this->db = $pdo;
        return $this;
    }
    
    /**
     * Cargar datos desde array
     */
    public function fromArray($data) {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
        return $this;
    }
    
    /**
     * Convertir a array
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'assigned_to' => $this->assigned_to,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at
        ];
    }
    
    /**
     * Convertir a array con información completa (con joins)
     */
    public function toArrayComplete() {
        $baseArray = $this->toArray();
        
        // Agregar información adicional si está disponible
        if (isset($this->assignee_username)) {
            $baseArray['assignee'] = [
                'id' => $this->assigned_to,
                'username' => $this->assignee_username,
                'first_name' => $this->assignee_first_name,
                'last_name' => $this->assignee_last_name,
                'full_name' => $this->assignee_first_name . ' ' . $this->assignee_last_name
            ];
        }
        
        if (isset($this->creator_username)) {
            $baseArray['creator'] = [
                'id' => $this->created_by,
                'username' => $this->creator_username,
                'first_name' => $this->creator_first_name,
                'last_name' => $this->creator_last_name,
                'full_name' => $this->creator_first_name . ' ' . $this->creator_last_name
            ];
        }
        
        $baseArray['status_text'] = $this->getStatusText();
        $baseArray['priority_text'] = $this->getPriorityText();
        
        return $baseArray;
    }
    
    // Getters y Setters
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getStatus() { return $this->status; }
    public function getPriority() { return $this->priority; }
    public function getAssignedTo() { return $this->assigned_to; }
    public function getCreatedBy() { return $this->created_by; }
    public function getCreatedAt() { return $this->created_at; }
    
    public function setName($name) { 
        $this->name = trim($name);
        return $this; 
    }
    
    public function setDescription($description) { 
        $this->description = trim($description);
        return $this; 
    }
    
    public function setStatus($status) { 
        $validStatuses = [self::STATUS_PENDING, self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED];
        if (in_array($status, $validStatuses)) {
            $this->status = $status;
        }
        return $this; 
    }
    
    public function setPriority($priority) { 
        $validPriorities = [self::PRIORITY_LOW, self::PRIORITY_MEDIUM, self::PRIORITY_HIGH];
        if (in_array($priority, $validPriorities)) {
            $this->priority = $priority;
        }
        return $this; 
    }
    
    public function setAssignedTo($assigned_to) { 
        $this->assigned_to = $assigned_to ? (int)$assigned_to : null;
        return $this; 
    }
    
    public function setCreatedBy($created_by) { 
        $this->created_by = (int)$created_by;
        return $this; 
    }

    /**
     * MÉTODO INSERT - Crear nueva tarea
     */
    public function insert() {
        try {
            // Validaciones básicas
            if (empty($this->name)) {
                return [
                    'success' => false,
                    'error' => 'El nombre de la tarea es obligatorio'
                ];
            }
            
            if (empty($this->created_by)) {
                return [
                    'success' => false,
                    'error' => 'El creador de la tarea es obligatorio'
                ];
            }
            
            $sql = "INSERT INTO task (
                name, description, status, priority, assigned_to, created_by
            ) VALUES (
                :name, :description, :status, :priority, :assigned_to, :created_by
            )";
            
            $stmt = $this->db->prepare($sql);
            
            $stmt->execute([
                ':name' => $this->name,
                ':description' => $this->description,
                ':status' => $this->status ?? self::STATUS_PENDING,
                ':priority' => $this->priority ?? self::PRIORITY_MEDIUM,
                ':assigned_to' => $this->assigned_to,
                ':created_by' => $this->created_by
            ]);
            
            // Obtener el ID generado
            $this->id = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'id' => $this->id,
                'message' => 'Tarea creada exitosamente'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al crear la tarea: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * MÉTODO UPDATE - Actualizar tarea existente
     */
    public function update() {
        try {
            if (empty($this->id)) {
                return [
                    'success' => false,
                    'error' => 'No se puede actualizar una tarea sin ID'
                ];
            }
            
            $sql = "UPDATE task SET 
                name = :name,
                description = :description,
                status = :status,
                priority = :priority,
                assigned_to = :assigned_to
            WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            
            $stmt->execute([
                ':name' => $this->name,
                ':description' => $this->description,
                ':status' => $this->status,
                ':priority' => $this->priority,
                ':assigned_to' => $this->assigned_to,
                ':id' => $this->id
            ]);
            
            $rowCount = $stmt->rowCount();
            
            return [
                'success' => true,
                'affected_rows' => $rowCount,
                'message' => $rowCount > 0 ? 'Tarea actualizada exitosamente' : 'No se realizaron cambios en la tarea'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al actualizar la tarea: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * MÉTODO DELETE - Eliminar tarea
     */
    public function delete() {
        try {
            if (empty($this->id)) {
                return [
                    'success' => false,
                    'error' => 'No se puede eliminar una tarea sin ID'
                ];
            }
            
            $sql = "DELETE FROM task WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $this->id]);
            
            $rowCount = $stmt->rowCount();
            
            return [
                'success' => true,
                'affected_rows' => $rowCount,
                'message' => $rowCount > 0 ? 'Tarea eliminada exitosamente' : 'No se encontró la tarea para eliminar'
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al eliminar la tarea: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * MÉTODO SAVE - Guardar (insert o update automático)
     */
    public function save() {
        if (empty($this->id)) {
            return $this->insert();
        } else {
            return $this->update();
        }
    }
    
    /**
     * MÉTODO ESTÁTICO - Buscar tarea por ID
     */
    public static function find($pdo, $id) {
        try {
            $sql = "SELECT t.* FROM task t WHERE t.id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $taskData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($taskData) {
                $task = new self($pdo);
                $task->fromArray($taskData);
                return $task;
            }
            
            return null;
            
        } catch (PDOException $e) {
            error_log("Error al buscar tarea: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * MÉTODO ESTÁTICO - Buscar tarea por ID con información completa
     */
    public static function findComplete($pdo, $id) {
        try {
            $sql = "SELECT 
                    t.*,
                    assignee.username as assignee_username,
                    assignee.first_name as assignee_first_name,
                    assignee.last_name as assignee_last_name,
                    creator.username as creator_username,
                    creator.first_name as creator_first_name,
                    creator.last_name as creator_last_name
                FROM task t
                LEFT JOIN users assignee ON t.assigned_to = assignee.id
                LEFT JOIN users creator ON t.created_by = creator.id
                WHERE t.id = :id";
                
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $taskData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($taskData) {
                $task = new self($pdo);
                $task->fromArray($taskData);
                return $task;
            }
            
            return null;
            
        } catch (PDOException $e) {
            error_log("Error al buscar tarea completa: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * MÉTODO ESTÁTICO - Obtener todas las tareas
     */
    public static function getAll($pdo, $filters = []) {
        try {
            $whereConditions = [];
            $params = [];
            
            // Construir condiciones WHERE basadas en filtros
            if (isset($filters['status']) && $filters['status'] !== 'all') {
                $whereConditions[] = 't.status = :status';
                $params[':status'] = $filters['status'];
            }
            
            if (isset($filters['assigned_to']) && $filters['assigned_to'] !== 'all') {
                $whereConditions[] = 't.assigned_to = :assigned_to';
                $params[':assigned_to'] = (int)$filters['assigned_to'];
            }
            
            if (isset($filters['priority']) && $filters['priority'] !== 'all') {
                $whereConditions[] = 't.priority = :priority';
                $params[':priority'] = $filters['priority'];
            }
            
            if (isset($filters['created_by']) && $filters['created_by'] !== 'all') {
                $whereConditions[] = 't.created_by = :created_by';
                $params[':created_by'] = (int)$filters['created_by'];
            }
            
            if (isset($filters['search']) && !empty($filters['search'])) {
                $whereConditions[] = '(t.name LIKE :search OR t.description LIKE :search)';
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            $whereClause = '';
            if (!empty($whereConditions)) {
                $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
            }
            
            $sql = "SELECT t.* FROM task t {$whereClause} ORDER BY 
                CASE t.priority 
                    WHEN 'high' THEN 1 
                    WHEN 'medium' THEN 2 
                    WHEN 'low' THEN 3 
                END,
                t.created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $tasks = [];
            while ($taskData = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $task = new self($pdo);
                $task->fromArray($taskData);
                $tasks[] = $task;
            }
            
            return $tasks;
            
        } catch (PDOException $e) {
            error_log("Error al obtener tareas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * MÉTODO ESTÁTICO - Obtener todas las tareas con información completa
     */
    public static function allComplete($pdo, $filters = []) {
        try {
            $whereConditions = [];
            $params = [];
            
            // Construir condiciones WHERE basadas en filtros
            if (isset($filters['status']) && $filters['status'] !== 'all') {
                $whereConditions[] = 't.status = :status';
                $params[':status'] = $filters['status'];
            }
            
            if (isset($filters['assigned_to']) && $filters['assigned_to'] !== 'all') {
                $whereConditions[] = 't.assigned_to = :assigned_to';
                $params[':assigned_to'] = (int)$filters['assigned_to'];
            }
            
            if (isset($filters['priority']) && $filters['priority'] !== 'all') {
                $whereConditions[] = 't.priority = :priority';
                $params[':priority'] = $filters['priority'];
            }
            
            if (isset($filters['created_by']) && $filters['created_by'] !== 'all') {
                $whereConditions[] = 't.created_by = :created_by';
                $params[':created_by'] = (int)$filters['created_by'];
            }
            
            if (isset($filters['search']) && !empty($filters['search'])) {
                $whereConditions[] = '(t.name LIKE :search OR t.description LIKE :search)';
                $params[':search'] = '%' . $filters['search'] . '%';
            }
            
            $whereClause = '';
            if (!empty($whereConditions)) {
                $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
            }
            
            $sql = "SELECT 
                    t.*,
                    assignee.username as assignee_username,
                    assignee.first_name as assignee_first_name,
                    assignee.last_name as assignee_last_name,
                    creator.username as creator_username,
                    creator.first_name as creator_first_name,
                    creator.last_name as creator_last_name
                FROM task t
                LEFT JOIN users assignee ON t.assigned_to = assignee.id
                LEFT JOIN users creator ON t.created_by = creator.id
                {$whereClause} 
                ORDER BY 
                    CASE t.priority 
                        WHEN 'high' THEN 1 
                        WHEN 'medium' THEN 2 
                        WHEN 'low' THEN 3 
                    END,
                    t.created_at DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $tasks = [];
            while ($taskData = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $task = new self($pdo);
                $task->fromArray($taskData);
                $tasks[] = $task;
            }
            
            return $tasks;
            
        } catch (PDOException $e) {
            error_log("Error al obtener tareas completas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * MÉTODO - Obtener texto amigable del estado
     */
    public function getStatusText() {
        $statusMap = [
            self::STATUS_PENDING => 'Pendiente',
            self::STATUS_IN_PROGRESS => 'En Progreso',
            self::STATUS_COMPLETED => 'Completada'
        ];
        return $statusMap[$this->status] ?? $this->status;
    }
    
    /**
     * MÉTODO - Obtener texto amigable de la prioridad
     */
    public function getPriorityText() {
        $priorityMap = [
            self::PRIORITY_LOW => 'Baja',
            self::PRIORITY_MEDIUM => 'Media',
            self::PRIORITY_HIGH => 'Alta'
        ];
        return $priorityMap[$this->priority] ?? $this->priority;
    }
    
    /**
     * MÉTODO - Formatear fecha
     */
    public function formatDate($dateString, $format = 'd/m/Y H:i') {
        if (empty($dateString)) {
            return 'No especificada';
        }
        
        $date = new DateTime($dateString);
        return $date->format($format);
    }
    
    /**
     * MÉTODO - Validar si los datos son válidos para guardar
     */
    public function isValid() {
        return !empty($this->name) && !empty($this->created_by);
    }
    
    /**
     * MÉTODO - Contar tareas por estado
     */
    public static function countByStatus($pdo) {
        try {
            $sql = "SELECT status, COUNT(*) as count FROM task GROUP BY status";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $counts = [];
            
            foreach ($results as $row) {
                $counts[$row['status']] = (int)$row['count'];
            }
            
            return $counts;
            
        } catch (PDOException $e) {
            error_log("Error al contar tareas por estado: " . $e->getMessage());
            return [];
        }
    }
}