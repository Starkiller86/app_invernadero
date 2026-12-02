<?php

namespace App\Filament\Concerns;

use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\View\View;

trait TieneEncabezado
{
    #[Unexposed]
    public function getHeader(): ?View
    {
        return view('filament.partials.encabezado', [
            'titulo' => $this->getHeading(),
            'descripcion' => $this->getSubheading(),
            'acciones' => $this->getCachedHeaderActions(),
            'insignia' => $this->insignia(),
        ]);
    }

    /**
     * @return array{icono: string, texto: string, tono?: string}|null
     */
    protected function insignia(): ?array
    {
        return null;
    }
}
