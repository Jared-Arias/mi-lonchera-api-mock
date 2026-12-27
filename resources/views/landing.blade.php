<!doctype html>
<html lang="es" data-theme="dark">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mi Lonchera — El bar escolar sin filas, con QR y control familiar</title>
    <meta
      name="description"
      content="Transforma el bar escolar con pedidos anticipados, billetera prepagada, carnet QR para estudiantes sin celular, POS rápido y control parental en tiempo real."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="icon" type="image/png" href="/landing/assets/logo.png" />
    <link rel="stylesheet" href="/landing/styles.css?v=5" />
  </head>
  <body>
    <a class="skip-link" href="#contenido">Saltar al contenido principal</a>

    <!-- Portale 3-Zone Editorial Navigation -->
    <header class="nav-shell" id="top">
      <nav class="nav-grid" aria-label="Navegación principal">
        <a class="brand-wordmark" href="#top" aria-label="Mi Lonchera Inicio">
          <img src="/landing/assets/logo.png" alt="" width="28" height="28" />
          <span>MI LONCHERA</span>
        </a>

        <div class="nav-pill" id="navLinks">
          <a href="#funciones" class="is-active">Funciones</a>
          <a href="#roles">Roles</a>
          <a href="#como-funciona">Cómo funciona</a>
          <a href="#piloto">Piloto</a>
        </div>

        <div class="nav-right">
          <button
            type="button"
            class="nav-glass-btn"
            id="themeToggle"
            aria-label="Cambiar tema claro u oscuro"
            title="Cambiar tema"
          >
            <svg
              class="icon-sun"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <circle cx="12" cy="12" r="4" />
              <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
            <svg
              class="icon-moon"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
            <span class="nav-theme-label">Tema</span>
          </button>

          <a class="btn btn-white btn-nav" href="#piloto">Solicitar piloto</a>

          <button
            type="button"
            class="nav-glass-btn mobile-menu-btn"
            id="menuToggle"
            aria-label="Abrir menú"
            aria-expanded="false"
            aria-controls="navLinks"
          >
            <svg
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              aria-hidden="true"
            >
              <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>
        </div>
      </nav>
    </header>

    <main id="contenido">
      <!-- PORTALE-STYLE VERTICAL FROSTED-GLASS LUNCHBOX HERO (Auto-transition on slight scroll) -->
      <section class="portal-hero" id="portalHero" aria-label="Presentación de Mi Lonchera">
        <div class="portal-viewport">
          <!-- Atmospheric Horizon Backdrop (switches cleanly between dark & light themes) -->
          <div class="portal-backdrop" id="portalBackdrop" aria-hidden="true">
            <img src="/landing/assets/hero-bg.jpg" alt="" class="theme-only-dark" />
            <img src="/landing/assets/hero-bg-light.jpg" alt="" class="theme-only-light" />
            <div class="portal-glow-core"></div>
            <div class="portal-vignette"></div>
          </div>

          <!-- Centerpiece: Real Vertical Translucent Frosted-Glass Fruit Lunchbox + Glowing Portal Doorway -->
          <div class="portal-stage" id="portalStage" aria-hidden="true">
            <div class="lunchbox-3d" id="glassLonchera">
              <img
                src="/landing/assets/hero-lonchera-dark.jpg"
                alt="Lonchera escolar translúcida con frutas frescas"
                class="lunchbox-img theme-only-dark"
              />
              <img
                src="/landing/assets/hero-lonchera-light.jpg"
                alt="Lonchera escolar translúcida con frutas frescas"
                class="lunchbox-img theme-only-light"
              />
              <!-- Luminous Portale Doorway Frame (ignites & expands on scroll) -->
              <div class="portal-doorway" id="portalDoorway"></div>
            </div>
          </div>

          <!-- Exact Portale Bottom Editorial Overlay: Left Headline + CTAs / Right Description -->
          <div class="portal-overlay-bottom" id="portalBottom">
            <div class="portal-left" id="portalLeft">
              <div class="portal-eyebrow">
                <span class="eyebrow-sq" aria-hidden="true"></span>
                <span>Ecosistema escolar inteligente · iOS &amp; Android</span>
              </div>
              <h1>
                Tu Lonchera Escolar<br />
                Sin Filas Ni Efectivo
              </h1>
              <div class="portal-ctas">
                <button type="button" class="btn btn-white" id="heroEnterBtn">Ver funciones</button>
                <a class="btn btn-outline-glass" href="#piloto">Solicitar piloto</a>
              </div>
            </div>

            <div class="portal-right" id="portalRight">
              <p>
                Mi Lonchera conecta a padres, estudiantes y bares escolares en
                una sola app. Pedidos anticipados con QR, billetera prepagada en
                dólares, carnet escolar y POS rápido en tiempo real.
              </p>
              <button type="button" class="scroll-hint-inline" id="heroScrollHint" aria-label="Entrar a la siguiente escena">
                <span>Desliza para entrar</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 5v14M5 12l7 7 7-7" />
                </svg>
              </button>
            </div>
          </div>

          <!-- SCENE 2: Revealed seamlessly after passing through the luminous lunchbox portal -->
          <div class="portal-scene-2" id="portalScene2" aria-hidden="true">
            <div class="scene2-inner">
              <div class="scene2-top-left">
                <h2 class="scene2-heading">Todo Listo</h2>
              </div>

              <div class="scene2-center-art" aria-hidden="true">
                <div class="scene2-glow"></div>
                <img
                  src="/landing/assets/hero-lonchera-dark.jpg"
                  alt=""
                  class="scene2-lonchera theme-only-dark"
                />
                <img
                  src="/landing/assets/hero-lonchera-light.jpg"
                  alt=""
                  class="scene2-lonchera theme-only-light"
                />
              </div>

              <div class="scene2-mid-right">
                <h2 class="scene2-heading">Antes Del Recreo</h2>
              </div>

              <div class="scene2-bottom-row">
                <div class="scene2-bottom-left">
                  <p>
                    Arma la lonchera desde casa o en minutos antes de salir a
                    clase. Paga con billetera prepagada en dólares y retira en
                    mostrador en menos de 5 segundos con QR.
                  </p>
                  <div class="scene2-actions">
                    <a class="btn btn-primary" href="#piloto">Solicitar piloto gratis</a>
                    <a class="btn btn-secondary-subtle" href="#funciones">Explorar funciones</a>
                  </div>
                </div>

                <div class="scene2-bottom-right">
                  <button type="button" class="scene2-back-btn" id="portalBackBtn">
                    ↑ Volver al portal
                  </button>
                  <a class="scene2-scroll-down" href="#metricas">
                    <span>Seguir bajando</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M12 5v14M5 12l7 7 7-7" />
                    </svg>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- LIVE METRICS BAND -->
      <section class="metrics-band" id="metricas" aria-label="Indicadores clave">
        <div class="container metrics-grid">
          <div class="metric-item reveal">
            <span class="metric-value">5 roles</span>
            <span class="metric-label">Estudiante, Tutor, POS, Operador y Admin en una sola app</span>
          </div>
          <div class="metric-item reveal">
            <span class="metric-value">&lt; 5 seg</span>
            <span class="metric-label">Entrega en mostrador escaneando pase o carnet QR</span>
          </div>
          <div class="metric-item reveal">
            <span class="metric-value">100%</span>
            <span class="metric-label">Control parental de límites, horarios y alergias</span>
          </div>
          <div class="metric-item reveal">
            <span class="metric-value">USD+</span>
            <span class="metric-label">Preparado para multimoneda y sincronización en vivo</span>
          </div>
        </div>
      </section>

      <!-- ASYMMETRIC BENTO EDITORIAL FEATURES -->
      <section class="section" id="funciones">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Diseñada para recreos de 15 minutos</span>
            <h2>Todo lo que un bar escolar moderno necesita.</h2>
            <p>
              Eliminamos el caos del efectivo y las filas eternas conectando a
              familias, estudiantes y concesionarios en tiempo real.
            </p>
          </div>

          <div class="bento-grid">
            <article class="bento-card bento-wide reveal">
              <div class="bento-copy">
                <span class="bento-tag tag-leaf">Retiro QR instantáneo</span>
                <h3>Pide antes del recreo y retira sin esperar</h3>
                <p>
                  El estudiante o su tutor elige del menú del día, selecciona
                  Recreo o Almuerzo y recibe un pase QR interactivo. En el bar,
                  el operador escanea y entrega en un toque.
                </p>
                <ul class="check-list">
                  <li>Línea de tiempo en vivo (Recibido · Preparando · Listo QR)</li>
                  <li>Notificaciones instantáneas por WebSockets</li>
                  <li>Menú con favoritos, combos del día y filtros por saldo</li>
                </ul>
              </div>
              <div class="bento-media">
                <img
                  src="/landing/assets/feature-qr.jpg"
                  alt="Pase digital QR 3D de Mi Lonchera"
                  loading="lazy"
                />
              </div>
            </article>

            <article class="bento-card reveal">
              <div class="bento-media bento-media-sm">
                <img
                  src="/landing/assets/feature-control.jpg"
                  alt="Escudo y billetera de control familiar 3D"
                  loading="lazy"
                />
              </div>
              <div class="bento-copy">
                <span class="bento-tag tag-emerald">Control familiar</span>
                <h3>Billetera prepagada, alergias y hábitos</h3>
                <p>
                  Recarga semanal o mensual sin comisiones por cada snack. Fija
                  topes diarios, horarios permitidos, bloquea alérgenos y revisa
                  el gráfico nutricional de tus hijos.
                </p>
              </div>
            </article>

            <article class="bento-card reveal">
              <div class="bento-media bento-media-sm">
                <img
                  src="/landing/assets/feature-profile.jpg"
                  alt="Carnet escolar digital QR 3D"
                  loading="lazy"
                />
              </div>
              <div class="bento-copy">
                <span class="bento-tag tag-honey">Sin necesidad de celular</span>
                <h3>Carnet QR para niños pequeños</h3>
                <p>
                  ¿Colegio sin celulares? El tutor hace la pre-orden desde casa y
                  el estudiante solo muestra su carnet QR impreso en el mostrador
                  para cobrar o retirar.
                </p>
              </div>
            </article>

            <article class="bento-card bento-wide bento-reverse reveal">
              <div class="bento-copy">
                <span class="bento-tag tag-leaf">Terminal POS &amp; Finanzas</span>
                <h3>Caja ultrarrápida con arqueo y gráficos</h3>
                <p>
                  Un punto de venta completo para el concesionario: venta a
                  consumidor final o cargo directo al estudiante, cálculo de
                  vuelto, comprobantes y cierre diario exportable en 1 toque.
                </p>
                <ul class="check-list">
                  <li>Gráfico interactivo de ventas y margen estimado</li>
                  <li>Escáner integrado de carnet estudiantil y pase QR</li>
                  <li>Exportación de arqueo diario por WhatsApp o correo</li>
                </ul>
              </div>
              <div class="bento-media">
                <img
                  src="/landing/assets/feature-pos.jpg"
                  alt="Terminal POS contactless 3D de Mi Lonchera"
                  loading="lazy"
                />
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- INTERACTIVE 5-ROLE ECOSYSTEM -->
      <section class="section section-tinted" id="roles">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Un ecosistema completo</span>
            <h2>Una app pensada para cada persona del colegio.</h2>
            <p>
              Cambia de rol para descubrir cómo Mi Lonchera simplifica el día a
              día de toda la comunidad educativa.
            </p>
          </div>

          <div class="roles-switcher reveal" role="tablist" aria-label="Roles de la aplicación">
            <button type="button" class="role-tab is-active" role="tab" aria-selected="true" data-role="student">
              Estudiante
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="guardian">
              Tutor / Padre
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="pos">
              Caja POS
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="operator">
              Operador Bar
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="admin">
              Administrador
            </button>
          </div>

          <div class="role-panel reveal" id="rolePanel">
            <div class="role-visual">
              <img
                id="roleImage"
                src="/landing/assets/feature-menu.jpg"
                alt="Vista de Estudiante en Mi Lonchera"
              />
            </div>
            <div class="role-content">
              <span class="bento-tag tag-leaf" id="roleTag">Experiencia Estudiante</span>
              <h3 id="roleTitle">Pide tu recreo en segundos y retira sin hacer fila</h3>
              <p id="roleDesc">
                Explora combos del día, guarda tus comidas favoritas, filtra
                según tu saldo disponible y muestra tu pase QR animado en el
                mostrador.
              </p>
              <ul class="check-list" id="roleBullets">
                <li>Menú visual con sugeridos, favoritos y combos</li>
                <li>Seguimiento en vivo hasta que el pedido esté listo</li>
                <li>Carnet QR digital y repetición de último pedido en 1 toque</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- HOW IT WORKS -->
      <section class="section" id="como-funciona">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Implementación sin fricción</span>
            <h2>Del registro al primer recreo sin filas en 3 pasos.</h2>
          </div>

          <div class="steps-grid">
            <div class="step-card reveal">
              <span class="step-num">01</span>
              <h3>Configura el menú y recarga saldo</h3>
              <p>
                El bar carga sus productos en dólares (o moneda local) y los
                padres recargan la billetera escolar semanal o mensualmente.
              </p>
            </div>
            <div class="step-card reveal">
              <span class="step-num">02</span>
              <h3>Pedido anticipado o carnet QR</h3>
              <p>
                El estudiante pide desde su celular o el tutor programa la
                lonchera desde casa. Para niños pequeños basta su carnet QR.
              </p>
            </div>
            <div class="step-card reveal">
              <span class="step-num">03</span>
              <h3>Escaneo en 1 toque y cierre diario</h3>
              <p>
                El operador o cajero valida el QR en segundos, el saldo se
                descuenta automáticamente y el reporte del día queda listo.
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- PILOT CTA & INTERACTIVE FORM -->
      <section class="section section-cta" id="piloto">
        <div class="container cta-grid">
          <div class="cta-copy reveal">
            <span class="eyebrow">Piloto para colegios y bares</span>
            <h2>Lleva Mi Lonchera a tu colegio este año lectivo.</h2>
            <p>
              Arranca con un piloto guiado sin costos de instalación. Te
              acompañamos en la carga del menú, capacitación al equipo del bar y
              lanzamiento con las familias.
            </p>
            <div class="cta-highlights">
              <div>
                <strong>Modelo híbrido sin sorpresas</strong>
                <span>App 100% gratuita para padres y estudiantes.</span>
              </div>
              <div>
                <strong>Listo en menos de 48 horas</strong>
                <span>Catálogo, roles y carnets QR configurados a medida.</span>
              </div>
            </div>
          </div>

          <form class="pilot-form reveal" id="pilotForm" novalidate>
            <h3>Solicitar demo o piloto</h3>
            <p class="form-sub">Déjanos tus datos y coordinamos una demostración en vivo.</p>

            <div class="field">
              <label for="schoolName">Nombre del colegio o bar</label>
              <input
                id="schoolName"
                name="schoolName"
                type="text"
                required
                placeholder="Ej. Unidad Educativa San José"
                autocomplete="organization"
              />
            </div>

            <div class="field-row">
              <div class="field">
                <label for="contactName">Tu nombre</label>
                <input
                  id="contactName"
                  name="contactName"
                  type="text"
                  required
                  placeholder="Ej. Carolina Morales"
                  autocomplete="name"
                />
              </div>

              <div class="field">
                <label for="contactRole">Tu rol</label>
                <select id="contactRole" name="contactRole" required>
                  <option value="concesionario">Concesionario de bar</option>
                  <option value="colegio">Rectorado / Colegio</option>
                  <option value="padre">Padre / Comité</option>
                </select>
              </div>
            </div>

            <div class="field-row">
              <div class="field">
                <label for="contactEmail">Correo o WhatsApp</label>
                <input
                  id="contactEmail"
                  name="contactEmail"
                  type="text"
                  required
                  placeholder="correo@colegio.edu"
                  autocomplete="email"
                />
              </div>

              <div class="field">
                <label for="studentsCount">Estudiantes aprox.</label>
                <input
                  id="studentsCount"
                  name="studentsCount"
                  type="number"
                  min="20"
                  max="10000"
                  placeholder="Ej. 500"
                />
              </div>
            </div>

            <p class="form-error" id="formError" role="alert" hidden></p>

            <button type="submit" class="btn btn-primary btn-full" id="submitBtn">
              Solicitar demostración
            </button>

            <div class="form-success" id="formSuccess" role="status" hidden>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="m8 12.5 2.5 2.5L16 9.5" />
              </svg>
              <div>
                <strong>¡Solicitud registrada!</strong>
                <p>Te contactaremos pronto para agendar tu demo en vivo de Mi Lonchera.</p>
              </div>
            </div>
          </form>
        </div>
      </section>
    </main>

    <footer class="footer">
      <div class="container footer-inner">
        <div class="brand-wordmark footer-brand">
          <img src="/landing/assets/logo.png" alt="" width="24" height="24" />
          <span>MI LONCHERA</span>
        </div>
        <p class="footer-copy">
          Buena comida, mejores días · Plataforma escolar para iOS y Android.
        </p>
        <div class="footer-links">
          <a href="#funciones">Funciones</a>
          <a href="#roles">Roles</a>
          <a href="#piloto">Contacto</a>
        </div>
      </div>
    </footer>

    <script src="/landing/script.js?v=5"></script>
  </body>
</html>
