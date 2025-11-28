<?php
/**
 * Modelo User para operaciones con usuarios
 */

class User {
    private $db;
    private $id;
    private $username;
    private $email;
    private $password;
    private $first_name;
    private $last_name;
    private $is_active;
    private $created_at;
    private $updated_at;
    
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
            'username' => $this->username,
            'email' => $this->email,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function getEmail() { return $this->email; }
    public function getFirstName() { return $this->first_name; }
    public function getLastName() { return $this->last_name; }
    public function getFullName() { return $this->first_name . ' ' . $this->last_name; }
    public function getIsActive() { return $this->is_active; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }
    
    /**
     * MÉTODO ESTÁTICO - Obtener todos los usuarios activos
     */
    public static function allActive($pdo) {
        try {
            $sql = "SELECT id, username, email, first_name, last_name FROM users WHERE is_active = TRUE ORDER BY first_name, last_name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            
            $users = [];
            while ($userData = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $user = new self($pdo);
                $user->fromArray($userData);
                $users[] = $user;
            }
            
            return $users;
            
        } catch (PDOException $e) {
            error_log("Error al obtener usuarios activos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * MÉTODO ESTÁTICO - Buscar usuario por ID
     */
    public static function find($pdo, $id) {
        try {
            $sql = "SELECT * FROM users WHERE id = :id AND is_active = TRUE";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userData) {
                $user = new self($pdo);
                $user->fromArray($userData);
                return $user;
            }
            
            return null;
            
        } catch (PDOException $e) {
            error_log("Error al buscar usuario: " . $e->getMessage());
            return null;
        }
    }
}