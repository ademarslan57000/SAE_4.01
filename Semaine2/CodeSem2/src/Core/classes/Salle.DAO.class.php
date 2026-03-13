<?php

require_once("Salle.class.php");

class SalleDAO {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function create(Salle $salle) {
        $query = "INSERT INTO salle (nom_salle, etage, id_bat, id_dpt, capacite, intercal) 
                  VALUES (:nom_salle, :etage, :id_bat, :id_dpt, :capacite, :intercal)";
        
        $stmt = $this->pdo->prepare($query);
        
        $stmt->bindValue(':nom_salle', $salle->getNomSalle());
        $stmt->bindValue(':etage', $salle->getEtage(), PDO::PARAM_INT);
        $stmt->bindValue(':id_bat', $salle->getIdBat(), PDO::PARAM_INT);
        $stmt->bindValue(':id_dpt', $salle->getIdDpt(), PDO::PARAM_INT);
        $stmt->bindValue(':capacite', $salle->getCapacite(), PDO::PARAM_INT);
        $stmt->bindValue(':intercal', $salle->getIntercal(), PDO::PARAM_INT);
        
        $result = $stmt->execute();
        
        if ($result) {
            $salle->setId($this->pdo->lastInsertId());
        }
        
        return $result;
    }

    public function getById($id) {
        $query = "SELECT * FROM salle WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row) {
            return new Salle(
                $row['id'],
                $row['nom_salle'],
                $row['etage'],
                $row['id_bat'],
                $row['id_dpt'],
                $row['capacite'],
                $row['intercal']
            );
        }
        
        return null; 
    }

    public function getAll() {
        $query = "SELECT * FROM salle";
        $stmt = $this->pdo->query($query);
        
        $salles = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $salles[] = new Salle(
                $row['id'],
                $row['nom_salle'],
                $row['etage'],
                $row['id_bat'],
                $row['id_dpt'],
                $row['capacite'],
                $row['intercal']
            );
        }
        
        return $salles;
    }

    public function update(Salle $salle) {
        $query = "UPDATE salle 
                  SET nom_salle = :nom_salle, etage = :etage, id_bat = :id_bat, 
                      id_dpt = :id_dpt, capacite = :capacite, intercal = :intercal 
                  WHERE id = :id";
                  
        $stmt = $this->pdo->prepare($query);
        
        $stmt->bindValue(':id', $salle->getId(), PDO::PARAM_INT);
        $stmt->bindValue(':nom_salle', $salle->getNomSalle());
        $stmt->bindValue(':etage', $salle->getEtage(), PDO::PARAM_INT);
        $stmt->bindValue(':id_bat', $salle->getIdBat(), PDO::PARAM_INT);
        $stmt->bindValue(':id_dpt', $salle->getIdDpt(), PDO::PARAM_INT);
        $stmt->bindValue(':capacite', $salle->getCapacite(), PDO::PARAM_INT);
        $stmt->bindValue(':intercal', $salle->getIntercal(), PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    public function delete($id) {
        $query = "DELETE FROM salle WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
?>