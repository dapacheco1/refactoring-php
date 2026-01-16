<?php
namespace App\Database;

abstract class Database{
    protected $user;
    protected $password;
    protected $db_host;
    protected $db_schema_name;
    protected $conn;
    public abstract function open_database_connection();
    public abstract function close_database_connection();
    public abstract function begin_transaction();
    public abstract function commit();
    public abstract function rollback();
    public abstract function rawQuery($sql);
}