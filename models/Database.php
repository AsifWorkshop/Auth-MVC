<?php
class Database{
    private $host="localhost";
    private $db_name="auth";
    private $password="";
    private $username="root";
    public $conn;

    public function getConnection()
    {
        $this->conn=null;
        try{
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $this->conn=new PDO(
                $dsn,
                $this->username,
                $this->password,
            );
        }catch(PDOException $err){
            echo "Connection Error : ".$err->getMessage();
            $this->conn=null;
        }

        return $this->conn;
    }
}