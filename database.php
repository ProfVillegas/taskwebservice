<?php
 class Database{
   private $host="localhost";
   private $dbname="Tasks";
   private $user="root";
   private $psw="";
   private $charset="utf8mb4";
   
   private $pdo;
   private $error;

   public function __construct()
   {
      $dsn ="mysql:host={$this->host};
      dbname={$this->dbname};
      charset={$this->charset}";

      $options =[
         PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES=>false,
      ];
      
      try{
         $this->pdo = new PDO($dsn,$this->user,
         $this->psw,$options);
      } catch(PDOException $e){
         $this->error=$e->getMessage();
         throw new Exception("Error en la conexión: ".
         $this->error);
      }
   }

   public function getConnection(){
      return $this->pdo;
   }
 }
?>