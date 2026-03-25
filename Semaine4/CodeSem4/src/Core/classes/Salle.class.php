<?php

class Salle
{
    private $id;
    private $nom_salle;
    private $etage;
    private $id_bat;
    private $id_dpt;
    private $capacite;


    public function __construct($id, $nom_salle, $etage, $id_bat, $id_dpt, $capacite)
    {
        $this->id = $id;
        $this->nom_salle = $nom_salle;
        $this->etage = $etage;
        $this->id_bat = $id_bat;
        $this->id_dpt = $id_dpt;
        $this->capacite = $capacite;
    }
    public function getId()
    {
        return $this->id;
    }

    public function getNomSalle()
    {
        return $this->nom_salle;
    }

    public function getEtage()
    {
        return $this->etage;
    }

    public function getIdBat()
    {
        return $this->id_bat;
    }

    public function getIdDpt()
    {
        return $this->id_dpt;
    }
    public function capacite()
    {
        return $this->capacite;
    }
    public function getCapacite()
    {
        return $this->capacite;
    }

    public function setId($id)
    {
        $this->id = $id;
    }
    public function setNomSalle($nom_salle)
    {
        $this->nom_salle = $nom_salle;
    }
    public function setEtage($etage)
    {
        $this->etage = $etage;
    }
    public function setIdBat($id_bat)
    {
        $this->id_bat = $id_bat;
    }
    public function setIdDpt($id_dpt)
    {
        $this->id_dpt = $id_dpt;
    }
    public function setCapacite($capacite)
    {
        $this->capacite = $capacite;
    }
}
?>