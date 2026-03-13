<?php

class PromotionDAO
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(Promotion $promo)
    {
        $query = "INSERT INTO promotion (nom_promo, annee, id_dpt) 
                  VALUES (:nom, :annee, :id_dpt)";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':nom', trim($promo->getNomPromo()));
        $stmt->bindValue(':annee', $promo->getAnnee(), PDO::PARAM_INT);
        $stmt->bindValue(':id_dpt', $promo->getIdDpt(), PDO::PARAM_INT);

        $result = $stmt->execute();
        if ($result) {
            $promo->setIdPromo($this->pdo->lastInsertId());
        }
        return $result;
    }

    public function getById($id_promo)
    {
        $query = "SELECT * FROM promotion WHERE id_promo = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id_promo, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return new Promotion($row['id_promo'], $row['nom_promo'], $row['annee'], $row['id_dpt']);
        }
        return null;
    }

    public function getAll()
    {
        $query = "SELECT * FROM promotion";
        $stmt = $this->pdo->query($query);

        $promos = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $promos[] = new Promotion($row['id_promo'], $row['nom_promo'], $row['annee'], $row['id_dpt']);
        }
        return $promos;
    }

    public function update(Promotion $promo)
    {
        $query = "UPDATE promotion 
                  SET nom_promo = :nom, annee = :annee, id_dpt = :id_dpt 
                  WHERE id_promo = :id";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':id', $promo->getIdPromo(), PDO::PARAM_INT);
        $stmt->bindValue(':nom', trim($promo->getNomPromo()));
        $stmt->bindValue(':annee', $promo->getAnnee(), PDO::PARAM_INT);
        $stmt->bindValue(':id_dpt', $promo->getIdDpt(), PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function delete($id_promo)
    {
        $query = "DELETE FROM promotion WHERE id_promo = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id_promo, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>