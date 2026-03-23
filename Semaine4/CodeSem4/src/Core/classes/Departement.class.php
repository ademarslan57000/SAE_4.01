<?php

class Departement
{
    private int $id_dpt;
    private string $nom_dpt;

    public function __construct(int $id_dpt = 0, string $nom_dpt = "")
    {
        $this->id_dpt = $id_dpt;
        $this->nom_dpt = $nom_dpt;
    }

    public function getIdDpt(): int
    {
        return $this->id_dpt;
    }

    public function getNomDpt(): string
    {
        return $this->nom_dpt;
    }

    public function setIdDpt(int $id_dpt): void
    {
        $this->id_dpt = $id_dpt;
    }

    public function setNomDpt(string $nom_dpt): void
    {
        $this->nom_dpt = $nom_dpt;
    }
}