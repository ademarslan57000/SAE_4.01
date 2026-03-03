<?php

class BatimentModel {
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo;    
    }

    public function getAll(){
        $sql = "SELECT * FROM batiment ORDER BY nom_bat";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>