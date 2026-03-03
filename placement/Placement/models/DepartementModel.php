<?php

class DepartementModel {
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo;    
    }

    public function getAll(){
        $sql = "SELECT * FROM departement ORDER BY nom_dpt";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>