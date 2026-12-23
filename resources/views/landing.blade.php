<!doctype html>
<html lang="es" data-theme="dark">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mi Lonchera â€” El bar escolar sin filas, con QR y control familiar</title>
    <meta
      name="description"
      content="Transforma el bar escolar con pedidos anticipados, billetera prepagada, carnet QR para estudiantes sin celular, POS rÃ¡pido y control parental en tiempo real."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&family=Nunito:wght@400;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="icon" type="image/png" href="/landing/assets/logo.png" />
    <link rel="stylesheet" href="/landing/styles.css?v=1" />
  </head>
  <body>
    <a class="skip-link" href="#contenido">Saltar al contenido principal</a>

    <!-- Floating Glass Navigation -->
    <header class="nav-shell" id="top">
      <nav class="nav-bar" aria-label="NavegaciÃ³n principal">
        <a class="brand" href="#top" aria-label="Mi Lonchera Inicio">
          <img src="/landing/assets/logo.png" alt="" width="34" height="34" />
          <span>Mi Lonchera</span>
        </a>

        <div class="nav-links" id="navLinks">
          <a href="#funciones">Funciones</a>
          <a href="#roles">Roles</a>
          <a href="#como-funciona">CÃ³mo funciona</a>
          <a href="#piloto">Piloto</a>
        </div>

        <div class="nav-actions">
          <button
            type="button"
            class="icon-btn"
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
          </button>

          <a class="btn btn-primary btn-sm" href="#piloto">Solicitar piloto</a>

          <button
            type="button"
            class="icon-btn mobile-menu-btn"
            id="menuToggle"
            aria-label="Abrir menÃº"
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
      <!-- PORTALE SCROLL-THROUGH-THE-LONCHERA HERO -->
      <section class="portal-hero" id="portalHero" aria-label="PresentaciÃ³n de Mi Lonchera">
        <div class="portal-sticky">
          <!-- Atmospheric Dunes Horizon -->
          <div class="portal-backdrop" id="portalBackdrop" aria-hidden="true">
            <img src="/landing/assets/hero-bg.jpg" alt="" />
            <div class="portal-vignette"></div>
          </div>

          <!-- Top Copy -->
          <div class="portal-copy" id="portalCopy">
            <div class="pill-badge">
              <span class="pill-dot" aria-hidden="true"></span>
              <span>Ecosistema escolar Â· iOS &amp; Android</span>
            </div>
            <h1>
              Tu lonchera escolar,<br />
              <span class="text-gradient">sin filas ni efectivo.</span>
            </h1>
            <p class="hero-lead">
              Pedidos anticipados con QR, billetera prepagada en dÃ³lares, carnet
              escolar para niÃ±os sin celular y POS rÃ¡pido para bares escolares.
            </p>
            <div class="hero-ctas">
              <a class="btn btn-primary" href="#piloto">
                <span>Agendar piloto gratis</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14M13 5l7 7-7 7" />
                </svg>
              </a>
              <a class="btn btn-glass" href="#roles">Explorar los 5 roles</a>
            </div>
          </div>

          <!-- Glowing 3D Frosted-Glass Lonchera Portal Centerpiece -->
          <div class="portal-stage" id="portalStage" aria-hidden="true">
            <div class="lonchera-portal-frame" id="loncheraFrame">
              <div class="lonchera-aura"></div>
              <div class="lonchera-ring"></div>
              <img
                src="/landing/assets/hero-lonchera.jpg"
                alt="Lonchera inteligente en vidrio esmerilado de Mi Lonchera"
                class="lonchera-art"
              />
              <div class="lonchera-sheen"></div>
            </div>
          </div>

          <!-- Scroll cue -->
          <div class="scroll-cue" id="scrollCue" aria-hidden="true">
            <span>Desliza para entrar a la lonchera</span>
            <div class="scroll-mouse">
              <div class="scroll-wheel"></div>
            </div>
          </div>
        </div>
      </section>

      <!-- LIVE METRICS BAND -->
      <section class="metrics-band" aria-label="Indicadores clave">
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
            <span class="metric-label">Control parental de lÃ­mites, horarios y alergias</span>
          </div>
          <div class="metric-item reveal">
            <span class="metric-value">USD+</span>
            <span class="metric-label">Preparado para multimoneda y sincronizaciÃ³n en vivo</span>
          </div>
        </div>
      </section>

      <!-- ASYMMETRIC BENTO EDITORIAL FEATURES -->
      <section class="section" id="funciones">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">DiseÃ±ada para recreos de 15 minutos</span>
            <h2>Todo lo que un bar escolar moderno necesita.</h2>
            <p>
              Eliminamos el caos del efectivo y las filas eternas conectando a
              familias, estudiantes y concesionarios en tiempo real.
            </p>
          </div>

          <div class="bento-grid">
            <!-- Feature 1: Large span -->
            <article class="bento-card bento-wide reveal">
              <div class="bento-copy">
                <span class="bento-tag tag-leaf">Retiro QR instantÃ¡neo</span>
                <h3>Pide antes del recreo y retira sin esperar</h3>
                <p>
                  El estudiante o su tutor elige del menÃº del dÃ­a, selecciona
                  Recreo o Almuerzo y recibe un pase QR interactivo. En el bar,
                  el operador escanea y entrega en un toque.
                </p>
                <ul class="check-list">
                  <li>LÃ­nea de tiempo en vivo (Recibido Â· Preparando Â· Listo QR)</li>
                  <li>Notificaciones instantÃ¡neas por WebSockets</li>
                  <li>MenÃº con favoritos, combos del dÃ­a y filtros por saldo</li>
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

            <!-- Feature 2 -->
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
                <h3>Billetera prepagada, alergias y hÃ¡bitos</h3>
                <p>
                  Recarga semanal o mensual sin comisiones por cada snack. Fija
                  topes diarios, horarios permitidos, bloquea alÃ©rgenos y revisa
                  el grÃ¡fico nutricional de tus hijos.
                </p>
              </div>
            </article>

            <!-- Feature 3 -->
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
                <h3>Carnet QR para niÃ±os pequeÃ±os</h3>
                <p>
                  Â¿Colegio sin celulares? El tutor hace la pre-orden desde casa y
                  el estudiante solo muestra su carnet QR impreso en el mostrador
                  para cobrar o retirar.
                </p>
              </div>
            </article>

            <!-- Feature 4: Large span -->
            <article class="bento-card bento-wide bento-reverse reveal">
              <div class="bento-copy">
                <span class="bento-tag tag-leaf">Terminal POS &amp; Finanzas</span>
                <h3>Caja ultrarrÃ¡pida con arqueo y grÃ¡ficos</h3>
                <p>
                  Un punto de venta completo para el concesionario: venta a
                  consumidor final o cargo directo al estudiante, cÃ¡lculo de
                  vuelto, comprobantes y cierre diario exportable en 1 toque.
                </p>
                <ul class="check-list">
                  <li>GrÃ¡fico interactivo de ventas y margen estimado</li>
                  <li>EscÃ¡ner integrado de carnet estudiantil y pase QR</li>
                  <li>ExportaciÃ³n de arqueo diario por WhatsApp o correo</li>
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
              Cambia de rol para descubrir cÃ³mo Mi Lonchera simplifica el dÃ­a a
              dÃ­a de toda la comunidad educativa.
            </p>
          </div>

          <div class="roles-switcher reveal" role="tablist" aria-label="Roles de la aplicaciÃ³n">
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
                Explora combos del dÃ­a, guarda tus comidas favoritas, filtra
                segÃºn tu saldo disponible y muestra tu pase QR animado en el
                mostrador.
              </p>
              <ul class="check-list" id="roleBullets">
                <li>MenÃº visual con sugeridos, favoritos y combos</li>
                <li>Seguimiento en vivo hasta que el pedido estÃ© listo</li>
                <li>Carnet QR digital y repeticiÃ³n de Ãºltimo pedido en 1 toque</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- HOW IT WORKS (3-STEP EDITORIAL FLOW) -->
      <section class="section" id="como-funciona">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">ImplementaciÃ³n sin fricciÃ³n</span>
            <h2>Del registro al primer recreo sin filas en 3 pasos.</h2>
          </div>

          <div class="steps-grid">
            <div class="step-card reveal">
              <span class="step-num">01</span>
              <h3>Configura el menÃº y recarga saldo</h3>
              <p>
                El bar carga sus productos en dÃ³lares (o moneda local) y los
                padres recargan la billetera escolar semanal o mensualmente.
              </p>
            </div>
            <div class="step-card reveal">
              <span class="step-num">02</span>
              <h3>Pedido anticipado o carnet QR</h3>
              <p>
                El estudiante pide desde su celular o el tutor programa la
                lonchera desde casa. Para niÃ±os pequeÃ±os basta su carnet QR.
              </p>
            </div>
            <div class="step-card reveal">
              <span class="step-num">03</span>
              <h3>Escaneo en 1 toque y cierre diario</h3>
              <p>
                El operador o cajero valida el QR en segundos, el saldo se
                descuenta automÃ¡ticamente y el reporte del dÃ­a queda listo.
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
            <h2>Lleva Mi Lonchera a tu colegio este aÃ±o lectivo.</h2>
            <p>
              Arranca con un piloto guiado sin costos de instalaciÃ³n. Te
              acompaÃ±amos en la carga del menÃº, capacitaciÃ³n al equipo del bar y
              lanzamiento con las familias.
            </p>
            <div class="cta-highlights">
              <div>
                <strong>Modelo hÃ­brido sin sorpresas</strong>
                <span>App 100% gratuita para padres y estudiantes.</span>
              </div>
              <div>
                <strong>Listo en menos de 48 horas</strong>
                <span>CatÃ¡logo, roles y carnets QR configurados a medida.</span>
              </div>
            </div>
          </div>

          <form class="pilot-form reveal" id="pilotForm" novalidate>
            <h3>Solicitar demo o piloto</h3>
            <p class="form-sub">DÃ©janos tus datos y coordinamos una demostraciÃ³n en vivo.</p>

            <div class="field">
              <label for="schoolName">Nombre del colegio o bar</label>
              <input
                id="schoolName"
                name="schoolName"
                type="text"
                required
                placeholder="Ej. Unidad Educativa San JosÃ©"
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
                  <option value="padre">Padre / ComitÃ©</option>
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
              Solicitar demostraciÃ³n
            </button>

            <div class="form-success" id="formSuccess" role="status" hidden>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="m8 12.5 2.5 2.5L16 9.5" />
              </svg>
              <div>
                <strong>Â¡Solicitud registrada!</strong>
                <p>Te contactaremos pronto para agendar tu demo en vivo de Mi Lonchera.</p>
              </div>
            </div>
          </form>
        </div>
      </section>
    </main>

    <footer class="footer">
      <div class="container footer-inner">
        <div class="brand">
          <img src="/landing/assets/logo.png" alt="" width="28" height="28" />
          <span>Mi Lonchera</span>
        </div>
        <p class="footer-copy">
          Buena comida, mejores dÃ­as Â· Plataforma escolar para iOS y Android.
        </p>
        <div class="footer-links">
          <a href="#funciones">Funciones</a>
          <a href="#roles">Roles</a>
          <a href="#piloto">Contacto</a>
        </div>
      </div>
    </footer>

    <script src="/landing/script.js?v=1"></script>
  </body>
</html>

