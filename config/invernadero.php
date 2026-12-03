<?php

return [

    /*
    | Origen de los datos: "simulada" usa las clases de demostración y "real" la base
    | de Supabase (conexión "invernadero").
    */
    'fuente' => env('INVERNADERO_FUENTE', 'simulada'),

    /*
    | Dirección del backend FastAPI, solo para comprobar que responde.
    */
    'backend_url' => env('BACKEND_URL'),

    /*
    | Días de alertas que se consultan, y minutos sin avisos que separan dos eventos.
    */
    'alertas_dias' => 30,
    'alertas_pausa_minutos' => 15,

];
