<?php

class BatimentDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $sql = "SELECT * FROM batiment";
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id_bat)
    {
        $sql = "SELECT * FROM batiment WHERE id_bat = :id_bat";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_bat' => $id_bat]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return new Batiment($row['id_bat'], $row['nom_bat'], $row['ad_bat']);
        }
        return null;
    }

    public function create(Batiment $batiment): bool
    {
        $sql = "INSERT INTO batiment (nom_bat, ad_bat) VALUES (:nom_bat, :ad_bat)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nom_bat' => $batiment->getNomBat(),
            'ad_bat' => $batiment->getAdBat()
        ]);
    }

    public function update(Batiment $batiment): bool
    {
        $sql = "UPDATE batiment SET nom_bat = :nom_bat, ad_bat = :ad_bat WHERE id_bat = :id_bat";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nom_bat' => $batiment->getNomBat(),
            'ad_bat' => $batiment->getAdBat(),
            'id_bat' => $batiment->getIdBat()
        ]);
    }

    public function delete(int $id_bat): bool
    {
        $sql = "DELETE FROM batiment WHERE id_bat = :id_bat";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id_bat' => $id_bat]);
    }
}