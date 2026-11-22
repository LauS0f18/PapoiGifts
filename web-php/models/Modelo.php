<?php
abstract class Modelo
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Conexion::obtener();
    }
}
