<?php

class Groupe {
    private $id_groupe;
    private $nom_groupe;
    private $id_promo;

    public function __construct($id_groupe, $nom_groupe, $id_promo) {
        $this->id_groupe = $id_groupe;
        $this->nom_groupe = $nom_groupe;
        $this->id_promo = $id_promo;
    }

    public function getIdGroupe() {
        return $this->id_groupe;
    }

    public function getNomGroupe() {
        return $this->nom_groupe;
    }

    public function getIdPromo() {
        return $this->id_promo;
    }
    
    public function setIdGroupe($id_groupe) {
        $this->id_groupe = $id_groupe;
    }
    
    public function setNomGroupe($nom_groupe) {
        $this->nom_groupe = $nom_groupe;
    }
    
    public function setIdPromo($id_promo) {
        $this->id_promo = $id_promo;
    }
}
?>