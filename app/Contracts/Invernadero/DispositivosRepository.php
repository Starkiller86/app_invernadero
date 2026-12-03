<?php

namespace App\Contracts\Invernadero;

use App\Data\Nodo;
use Illuminate\Support\Collection;

interface DispositivosRepository
{
    /**
     * Nodos del invernadero.
     *
     * @return Collection<int, Nodo>
     */
    public function nodos(): Collection;

    /**
     * Nodo principal del invernadero.
     */
    public function nodo(): Nodo;

    public function comprobarConexion(): bool;

    /**
     * Indica si responde el servidor que recibe las lecturas, o `null` si no se puede comprobar.
     */
    public function servidorDisponible(): ?bool;
}
