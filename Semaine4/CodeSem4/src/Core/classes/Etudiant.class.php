<?php

class Etudiant
{
    private $id_etudiant;
    private $nom_etudiant;
    private $prenom_etudiant;
    private $id_groupe;
    private $demigr;
    private $tiers_temps;
    private $mob_reduite;
    private $est_actif;

    public function __construct($id_etudiant, $nom_etudiant, $prenom_etudiant, $id_groupe, $demigr, $tiers_temps = 0, $mob_reduite = 0, $est_actif = 1)
    {
        $this->id_etudiant = $id_etudiant;
        $this->nom_etudiant = $nom_etudiant;
        $this->prenom_etudiant = $prenom_etudiant;
        $this->id_groupe = $id_groupe;
        $this->demigr = $demigr;
        $this->tiers_temps = $tiers_temps;
        $this->mob_reduite = $mob_reduite;
        $this->est_actif = $est_actif;
    }

    public function getIdEtudiant()
    {
        return $this->id_etudiant;
    }
    public function getNomEtudiant()
    {
        return $this->nom_etudiant;
    }
    public function getPrenomEtudiant()
    {
        return $this->prenom_etudiant;
    }
    public function getIdGroupe()
    {
        return $this->id_groupe;
    }
    public function getDemigr()
    {
        return $this->demigr;
    }
    public function getTiersTemps()
    {
        return $this->tiers_temps;
    }
    public function getMobReduite()
    {
        return $this->mob_reduite;
    }
    public function getEstActif()
    {
        return $this->est_actif;
    }

    public function setIdEtudiant($id_etudiant)
    {
        $this->id_etudiant = $id_etudiant;
    }
    public function setNomEtudiant($nom_etudiant)
    {
        $this->nom_etudiant = $nom_etudiant;
    }
    public function setPrenomEtudiant($prenom_etudiant)
    {
        $this->prenom_etudiant = $prenom_etudiant;
    }
    public function setIdGroupe($id_groupe)
    {
        $this->id_groupe = $id_groupe;
    }
    public function setDemigr($demigr)
    {
        $this->demigr = $demigr;
    }
    public function setTiersTemps($tiers_temps)
    {
        $this->tiers_temps = $tiers_temps;
    }
    public function setMobReduite($mob_reduite)
    {
        $this->mob_reduite = $mob_reduite;
    }
    public function setEstActif($est_actif)
    {
        $this->est_actif = $est_actif;
    }
}
?>