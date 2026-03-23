<?php

class Promotion
{
    private $id_promo;
    private $nom_promo;
    private $annee;
    private $id_dpt;

    public function __construct($id_promo, $nom_promo, $annee, $id_dpt)
    {
        $this->id_promo = $id_promo;
        $this->nom_promo = $nom_promo;
        $this->annee = $annee;
        $this->id_dpt = $id_dpt;
    }

    public function getIdPromo()
    {
        return $this->id_promo;
    }
    public function getNom_Promo()
    {
        return $this->nom_promo;
    }
    public function getAnnee()
    {
        return $this->annee;
    }
    public function getIdDpt()
    {
        return $this->id_dpt;
    }

    public function setIdPromo($id_promo)
    {
        $this->id_promo = $id_promo;
    }
    public function setNomPromo($nom_promo)
    {
        $this->nom_promo = $nom_promo;
    }
    public function setAnnee($annee)
    {
        $this->annee = $annee;
    }
    public function setIdDpt($id_dpt)
    {
        $this->id_dpt = $id_dpt;
    }
}
?>