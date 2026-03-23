<?php

class DepartementDAO
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $sql = "SELECT * FROM departement";
        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getById(int $id_dpt)
    {
        $sql = "SELECT * FROM departement WHERE id_dpt = :id_dpt";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_dpt' => $id_dpt]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return new Departement($row['id_dpt'], $row['nom_dpt']);
        }
        return null;
    }

    public function create(Departement $departement): bool
    {
        $sql = "INSERT INTO departement (nom_dpt) VALUES (:nom_dpt)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nom_dpt' => $departement->getNomDpt()
        ]);
    }

    public function update(Departement $departement): bool
    {
        $sql = "UPDATE departement SET nom_dpt = :nom_dpt WHERE id_dpt = :id_dpt";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nom_dpt' => $departement->getNomDpt(),
            'id_dpt' => $departement->getIdDpt()
        ]);
    }

    public function delete(int $id_dpt): bool
    {
        $sql = "DELETE FROM departement WHERE id_dpt = :id_dpt";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id_dpt' => $id_dpt]);
    }
}