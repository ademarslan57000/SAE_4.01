<?php

class EtudiantDAO
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(Etudiant $etudiant)
    {
        $query = "INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe, demigr, tiers_temps, mob_reduite, est_actif) 
                  VALUES (:nom, :prenom, :id_groupe, :demigr, :tiers_temps, :mob_reduite, :est_actif)";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':nom', trim($etudiant->getNomEtudiant()));
        $stmt->bindValue(':prenom', trim($etudiant->getPrenomEtudiant()));

        $stmt->bindValue(':id_groupe', $etudiant->getIdGroupe(), PDO::PARAM_INT);
        $stmt->bindValue(':demigr', $etudiant->getDemigr() ? trim($etudiant->getDemigr()) : null);
        $stmt->bindValue(':tiers_temps', $etudiant->getTiersTemps(), PDO::PARAM_INT);
        $stmt->bindValue(':mob_reduite', $etudiant->getMobReduite(), PDO::PARAM_INT);
        $stmt->bindValue(':est_actif', $etudiant->getEstActif(), PDO::PARAM_INT);

        $result = $stmt->execute();
        if ($result) {
            $etudiant->setIdEtudiant($this->pdo->lastInsertId());
        }
        return $result;
    }

    public function getById($id_etudiant)
    {
        $query = "SELECT * FROM etudiant WHERE id_etudiant = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id_etudiant, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return new Etudiant($row['id_etudiant'], $row['nom_etudiant'], $row['prenom_etudiant'], $row['id_groupe'], $row['demigr'], $row['tiers_temps'], $row['mob_reduite'], $row['est_actif']);
        }
        return null;
    }
    public function getByGroupe($id_groupe)
    {
        $query = "SELECT * FROM etudiant WHERE id_groupe = :id_groupe ORDER BY nom_etudiant, prenom_etudiant";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_groupe', $id_groupe, PDO::PARAM_INT);
        $stmt->execute();

        $etudiants = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $etudiants[] = new Etudiant($row['id_etudiant'], $row['nom_etudiant'], $row['prenom_etudiant'], $row['id_groupe'], $row['demigr'], $row['tiers_temps'], $row['mob_reduite'], $row['est_actif']);
        }
        return $etudiants;
    }
    public function updateGroup($id_etu, $id_grp)
    {
        $query = "UPDATE etudiant SET id_groupe = :id_grp WHERE id_etudiant = :id_etu";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id_grp', $id_grp, PDO::PARAM_INT);
        $stmt->bindValue(':id_etu', $id_etu, PDO::PARAM_INT);
        return $stmt->execute();
    }
    public function getAll()
    {
        $query = "SELECT * FROM etudiant";
        $stmt = $this->pdo->query($query);

        $etudiants = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $etudiants[] = new Etudiant($row['id_etudiant'], $row['nom_etudiant'], $row['prenom_etudiant'], $row['id_groupe'], $row['demigr'], $row['tiers_temps'], $row['mob_reduite'], $row['est_actif']);
        }
        return $etudiants;
    }

    public function update(Etudiant $etudiant)
    {
        $query = "UPDATE etudiant 
                  SET nom_etudiant = :nom, prenom_etudiant = :prenom, id_groupe = :id_groupe, 
                      demigr = :demigr, tiers_temps = :tiers_temps, mob_reduite = :mob_reduite, est_actif = :est_actif 
                  WHERE id_etudiant = :id";

        $stmt = $this->pdo->prepare($query);

        $stmt->bindValue(':id', $etudiant->getIdEtudiant(), PDO::PARAM_INT);
        $stmt->bindValue(':nom', trim($etudiant->getNomEtudiant()));
        $stmt->bindValue(':prenom', trim($etudiant->getPrenomEtudiant()));

        $stmt->bindValue(':id_groupe', $etudiant->getIdGroupe(), PDO::PARAM_INT);
        $stmt->bindValue(':demigr', $etudiant->getDemigr() ? trim($etudiant->getDemigr()) : null);
        $stmt->bindValue(':tiers_temps', $etudiant->getTiersTemps(), PDO::PARAM_INT);
        $stmt->bindValue(':mob_reduite', $etudiant->getMobReduite(), PDO::PARAM_INT);
        $stmt->bindValue(':est_actif', $etudiant->getEstActif(), PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function delete($id_etudiant)
    {
        $query = "DELETE FROM etudiant WHERE id_etudiant = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id_etudiant, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>