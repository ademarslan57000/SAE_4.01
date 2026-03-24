<?php

class GroupeDAO
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(Groupe $groupe)
    {
        $query = "INSERT INTO groupe (nom_groupe, id_promo) 
                  VALUES (:nom_groupe, :id_promo)";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':nom_groupe', $groupe->getNomGroupe());
        $stmt->bindValue(':id_promo', $groupe->getIdPromo(), PDO::PARAM_INT);

        $result = $stmt->execute();

        if ($result) {
            $groupe->setIdGroupe($this->pdo->lastInsertId());
        }

        return $result;
    }

    public function getById($id_groupe)
    {
        $query = "SELECT * FROM groupe WHERE id_groupe = :id_groupe";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_groupe', $id_groupe, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return new Groupe(
                $row['id_groupe'],
                $row['nom_groupe'],
                $row['id_promo']
            );
        }

        return null;
    }
    public function getByPromo($id_promo)
    {
        $query = "SELECT * FROM groupe WHERE id_promo = :id_promo ORDER BY nom_groupe";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_promo', $id_promo, PDO::PARAM_INT);
        $stmt->execute();

        $groupes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $groupes[] = new Groupe($row['id_groupe'], $row['nom_groupe'], $row['id_promo']);
        }
        return $groupes;
    }

    public function getAll()
    {
        $query = "SELECT * FROM groupe";
        $stmt = $this->pdo->query($query);

        $groupes = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $groupes[] = new Groupe(
                $row['id_groupe'],
                $row['nom_groupe'],
                $row['id_promo']
            );
        }

        return $groupes;
    }
    public function update(Groupe $groupe)
    {
        $query = "UPDATE groupe 
                  SET nom_groupe = :nom_groupe, id_promo = :id_promo 
                  WHERE id_groupe = :id_groupe";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':id_groupe', $groupe->getIdGroupe(), PDO::PARAM_INT);
        $stmt->bindValue(':nom_groupe', $groupe->getNomGroupe());
        $stmt->bindValue(':id_promo', $groupe->getIdPromo(), PDO::PARAM_INT);

        return $stmt->execute();
    }
    public function delete($id_groupe)
    {
        $query = "DELETE FROM groupe WHERE id_groupe = :id_groupe";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_groupe', $id_groupe, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
?>