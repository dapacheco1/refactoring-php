<?php
namespace App\Database;

class MySQLDatabase extends Database{
    
    public function __construct($user,$password,$db_host,$db_schema_name)
    {
        $this->user = $user;
        $this->password = $password;
        $this->db_host = $db_host;
        $this->db_schema_name = $db_schema_name;
        $this->open_database_connection();
    }
    public function open_database_connection(){
        $this->conn = mysqli_connect($this->db_host, $this->user,$this->password, $this->db_schema_name);
    }
    public function close_database_connection(){

    }
    public function begin_transaction(){

    }
    public function commit(){

    }
    public function rollback(){

    }

    public function rawQuery($sql){
        $queryResult = mysqli_query($this->conn, $sql);
        $queryObject = [];
        while ($row = mysqli_fetch_assoc($queryResult)) {
            $queryObject[] = $row;
        }
        return $queryObject;
    }
}