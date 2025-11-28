<?php

class Task{
    private $db;

    public function __construct($db)
    {
        $this->db=$db;
    }

    public function getAll($filtros=[]){
        $whereConditions=[];
        $params=[];

        //Status
        if(isset($filtros['status'])){
            $whereConditions[]="t.status = :status";
            $params[':status']=$filtros['status'];
        }

        //Assigned_to
        if(isset($filtros['assigned_to'])){
            $whereConditions[]='t.assigned_to = :assigned_to';
            $params[':assigned_to']=$filtros['assigned_to'];
        }
        
        if (isset($filters['search'])) {
            $whereConditions[] = '(t.name LIKE :search OR t.description LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }$sql = "
            SELECT 
                t.*,
                assignee.username AS assignee_username,
                assignee.first_name AS assignee_first_name,
                assignee.last_name AS assignee_last_name,
                creator.username AS creator_username,
                creator.first_name AS creator_first_name,
                creator.last_name AS creator_last_name,
                DATEDIFF(t.due_date, CURDATE()) AS days_remaining
            FROM tasks t
            LEFT JOIN users assignee ON t.assigned_to = assignee.id
            LEFT JOIN users creator ON t.created_by = creator.id
            {$whereClause}
            ORDER BY 
                CASE t.priority 
                    WHEN 'high' THEN 1 
                    WHEN 'medium' THEN 2 
                    WHEN 'low' THEN 3 
                END,
                t.due_date ASC
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    /**
     * Obtener tarea por ID
     */
    public function getById($id) {
        $sql = "
            SELECT 
                t.*,
                assignee.username AS assignee_username,
                assignee.first_name AS assignee_first_name,
                assignee.last_name AS assignee_last_name,
                creator.username AS creator_username,
                creator.first_name AS creator_first_name,
                creator.last_name AS creator_last_name
            FROM tasks t
            LEFT JOIN users assignee ON t.assigned_to = assignee.id
            LEFT JOIN users creator ON t.created_by = creator.id
            WHERE t.id = :id
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Contar total de tareas
     */
    public function getCount($filters = []) {
        $whereConditions = [];
        $params = [];
        
        // Misma lógica de filtros que getAll()
        if (isset($filters['status'])) {
            $whereConditions[] = 'status = :status';
            $params[':status'] = $filters['status'];
        }
        
        // ... otros filtros
        
        $whereClause = '';
        if (!empty($whereConditions)) {
            $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
        }
        
        $sql = "SELECT COUNT(*) as total FROM tasks {$whereClause}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetch()['total'];
    }
}
?>