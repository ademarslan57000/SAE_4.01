<?php

class MatiereDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $sql = "SELECT m.*, p.nom_promo, p.annee, d.nom_dpt 
                FROM matiere m 
                LEFT JOIN promotion p ON m.id_promo = p.id_promo
                LEFT JOIN departement d ON p.id_dpt = d.id_dpt";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id_mat)
    {
        $sql = "SELECT * FROM matiere WHERE id_mat = :id_mat";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_mat' => $id_mat]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return new Matiere($row['id_mat'], $row['nom_mat'], $row['id_promo']);
        }
        return null;
    }

    public function create(Matiere $matiere): bool
    {
        $sql = "INSERT INTO matiere (nom_mat, id_promo) VALUES (:nom_mat, :id_promo)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nom_mat' => $matiere->getNomMat(),
            'id_promo' => $matiere->getIdPromo()
        ]);
    }

    public function delete(int $id_mat): bool
    {
        $sql = "DELETE FROM matiere WHERE id_mat = :id_mat";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id_mat' => $id_mat]);
    }
}