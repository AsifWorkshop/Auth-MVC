<?php
require_once __DIR__ . '/Database.php';

class User{
    private $conn=null;

    public function __construct(){
        $db=new Database();
        $this->conn=$db->getConnection();
    }

    public function findByEmail($email){
        if (!$this->conn) return false;
        $query=("SELECT * FROM users WHERE email = :email");
        $stmt=$this->conn->prepare($query);
        $stmt->bindParam(":email",$email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByID($id){
        if (!$this->conn) return false;
        $query=("SELECT * FROM users WHERE id = :id");
        $stmt=$this->conn->prepare($query);
        $stmt->bindParam(":id",$id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($username,$email,$password){
        if(!$this->conn) return false;
        $password_hash=password_hash($password,PASSWORD_DEFAULT);
        $query="INSERT INTO users (name,email,password_hash) VALUES (:name,:email,:password_hash)";
        $stmt=$this->conn->prepare($query);
        $stmt->bindParam(":name",$username);
        $stmt->bindParam(":email",$email);
        $stmt->bindParam(":password_hash",$password_hash);

        if($stmt->execute()){
            return $this->conn->lastInsertId();
        }else{
            return false;
        }
    }
}