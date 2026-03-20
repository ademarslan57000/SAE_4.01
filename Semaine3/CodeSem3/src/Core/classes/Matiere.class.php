<?php

class Matiere
{
    private int $id_mat;
    private string $nom_mat;
    private int $id_promo;

    public function __construct(int $id_mat = 0, string $nom_mat = "", int $id_promo = 0)
    {
        $this->id_mat = $id_mat;
        $this->nom_mat = $nom_mat;
        $this->id_promo = $id_promo;
    }

    public function getIdMat(): int
    {
        return $this->id_mat;
    }

    public function getNomMat(): string
    {
        return $this->nom_mat;
    }

    public function getIdPromo(): int
    {
        return $this->id_promo;
    }

    public function setIdMat(int $id_mat): void
    {
        $this->id_mat = $id_mat;
    }

    public function setNomMat(string $nom_mat): void
    {
        $this->nom_mat = $nom_mat;
    }

    public function setIdPromo(int $id_promo): void
    {
        $this->id_promo = $id_promo;
    }
}