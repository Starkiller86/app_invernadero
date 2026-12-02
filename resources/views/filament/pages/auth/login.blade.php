<main class="inv-login">
    <section class="inv-login-acceso">
        @include('filament.partials.logo')

        <div class="inv-login-formulario">
            <div class="inv-login-titulo">
                <p class="inv-ceja">CULTIVA CON INFORMACIÓN</p>
                <h1>Tu invernadero, en equilibrio.</h1>
                <p>Inicia sesión para cuidar tu Jitomate y conocer lo que sucede, en tiempo real.</p>
            </div>

            <div class="inv-login-campos">
                {{ $this->content }}
                <button type="button" class="inv-enlace inv-login-olvido" wire:click="avisarContrasena">Olvidé mi contraseña</button>
            </div>

            <p class="inv-login-cuenta">¿Necesitas una cuenta? Contacta a tu administrador.</p>

            <div class="inv-login-app">
                @svg('inv-smartphone')
                <div>
                    <strong>Lleva tu invernadero contigo</strong>
                    <p>Instala la app para acceder desde tu pantalla de inicio. Sin tienda de aplicaciones.</p>
                </div>
                <button type="button" wire:click="avisarInstalacion">
                    @svg('inv-download')
                    Instalar app
                </button>
            </div>
        </div>

        <div class="inv-login-pie">
            <strong>UTEQ</strong>
            <span>Universidad Tecnológica de Querétaro</span>
            <span>@svg('inv-shield-check') Acceso seguro · Proyecto universitario IoT</span>
        </div>
    </section>

    <section class="inv-login-estanque">
        <p class="inv-ceja">@svg('inv-radio') NATURALEZA + TECNOLOGÍA</p>

        <div class="inv-estanque" aria-hidden="true">
            @foreach (['onda-exterior', 'onda-interior', 'nenufar-claro', 'nenufar-oscuro', 'flor-loto', 'tallo'] as $pieza)
                @svg('inv-' . $pieza, 'inv-dibujo inv-estanque-' . $pieza)
            @endforeach
        </div>

        <div>
            <h2>Escucha a tu cultivo. Actúa con certeza.</h2>
            <p>Cada lectura cuenta una historia. Conecta tus sensores, encuentra el equilibrio y toma mejores decisiones para tu Jitomate.</p>
        </div>

        <ul>
            <li>@svg('inv-activity') Monitoreo en vivo</li>
            <li>@svg('inv-bell') Alertas oportunas</li>
            <li>@svg('inv-sliders-horizontal') Control inteligente</li>
        </ul>
    </section>
</main>
