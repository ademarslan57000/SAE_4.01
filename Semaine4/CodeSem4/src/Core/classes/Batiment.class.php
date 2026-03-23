<?php

class Batiment
{
    private int $id_bat;
    private string $nom_bat;
    private string $ad_bat;

    public function __construct(int $id_bat = 0, string $nom_bat = "", string $ad_bat = "")
    {
        $this->id_bat = $id_bat;
        $this->nom_bat = $nom_bat;
        $this->ad_bat = $ad_bat;
    }

    public function getIdBat(): int
    {
        return $this->id_bat;
    }

    public function getNomBat(): string
    {
        return $this->nom_bat;
    }

    public function getAdBat(): string
    {
        return $this->ad_bat;
    }

    public function setIdBat(int $id_bat): void
    {
        $this->id_bat = $id_bat;
    }

    public function setNomBat(string $nom_bat): void
    {
        $this->nom_bat = $nom_bat;
    }

    public function setAdBat(string $ad_bat): void
    {
        $this->ad_bat = $ad_bat;
    }
}