<?php

namespace Tests\Feature;

use App\Models\Invernadero\Alerta;
use App\Models\Invernadero\Dispositivo;
use App\Models\Invernadero\Sensor;
use App\Models\Invernadero\Zona;
use Tests\ConDatosReales;
use Tests\TestCase;

class UnificarZonasTest extends TestCase
{
    use ConDatosReales;

    public function test_zones_are_merged_per_group_without_deleting_rows(): void
    {
        $this->activarDatosReales();
        config(['database.default' => 'invernadero']);

        $norte = Zona::factory()->create();
        $sur = Zona::factory()->for($norte->grupo)->create();
        $ajena = Zona::factory()->create();
        $nodo = Dispositivo::factory()->for($sur)->create(['nombre' => 'ESP32 - Nodo Zona Sur']);
        $nodoAjeno = Dispositivo::factory()->for($ajena)->create();
        $alerta = Alerta::factory()->for(Sensor::factory()->for($nodo))->create(['zona_id' => $sur->id]);

        (require collect(glob(database_path('migrations/*_unify_zones_into_one_greenhouse.php')))->sole())->up();

        $this->assertSame([$norte->id, 'ESP32 - Nodo 2'], [$nodo->refresh()->zona_id, $nodo->nombre]);
        $this->assertSame($norte->id, $alerta->refresh()->zona_id);
        $this->assertSame($ajena->id, $nodoAjeno->refresh()->zona_id);
        $this->assertDatabaseHas('zona', ['id' => $norte->id, 'nombre' => 'Invernadero', 'eliminado' => false]);
        $this->assertDatabaseHas('zona', ['id' => $sur->id, 'eliminado' => true]);
        $this->assertDatabaseCount('zona', 3);
    }
}
