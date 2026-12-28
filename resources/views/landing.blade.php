@php
  $rawUrl = rtrim(url('/'), '/');
  $host = strtolower((string) parse_url($rawUrl, PHP_URL_HOST));
  $isLocalHost = in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test');
  $siteUrl = $isLocalHost ? $rawUrl : preg_replace('/^http:/i', 'https:', $rawUrl);
  $ogImage = $siteUrl . '/landing/assets/og-share.jpg';
  $waRaw = preg_replace('/\D+/', '', (string) config('services.landing.whatsapp', '593969585943'));
  $waNumber = str_starts_with($waRaw, '0') ? '593' . substr($waRaw, 1) : $waRaw;
  $waHref = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode('Hola, quiero agendar una demo de Mi Lonchera para nuestro colegio o bar escolar.');
  $seoTitle = 'Mi Lonchera — Alimentación saludable, recreos sin filas y menos efectivo';
  $seoDescription = 'Plataforma escolar para Familia, Bar y Colegio: pedidos con QR, control de alergias, billetera prepagada, mensualidad y efectivo en caja. Diseñada considerando la LOPDP (Ecuador).';
@endphp
<!doctype html>
<html lang="es" data-theme="dark">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}" />
    <meta name="keywords" content="Mi Lonchera, bar escolar, lonchera escolar, pedidos anticipados colegio, billetera escolar prepagada, carnet QR estudiantes, POS bar escolar, control parental alimentación escolar" />
    <meta name="author" content="Mi Lonchera" />
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1" />
    <link rel="canonical" href="{{ $siteUrl }}/" />

    <!-- Theme color for mobile browser bars -->
    <meta name="theme-color" content="#0b0d0e" media="(prefers-color-scheme: dark)" />
    <meta name="theme-color" content="#f8f7f3" media="(prefers-color-scheme: light)" />

    <!-- Open Graph (WhatsApp, Facebook, LinkedIn, Telegram, iMessage) -->
    <meta property="og:type" content="website" />
    <meta property="og:locale" content="es_ES" />
    <meta property="og:site_name" content="Mi Lonchera" />
    <meta property="og:url" content="{{ $siteUrl }}/" />
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $seoDescription }}" />
    <meta property="og:image" content="{{ $ogImage }}" />
    <meta property="og:image:secure_url" content="{{ $ogImage }}" />
    <meta property="og:image:type" content="image/jpeg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta property="og:image:alt" content="Mi Lonchera — Pase digital QR y lonchera escolar inteligente" />

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:url" content="{{ $siteUrl }}/" />
    <meta name="twitter:title" content="{{ $seoTitle }}" />
    <meta name="twitter:description" content="{{ $seoDescription }}" />
    <meta name="twitter:image" content="{{ $ogImage }}" />
    <meta name="twitter:image:alt" content="Mi Lonchera — Pase digital QR y lonchera escolar inteligente" />

    <!-- Structured Data (Google Rich Results) -->
    <script type="application/ld+json">
      {
        "@@context": "https://schema.org",
        "@@type": "SoftwareApplication",
        "name": "Mi Lonchera",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "iOS, Android",
        "inLanguage": "es",
        "url": "{{ $siteUrl }}/",
        "image": "{{ $ogImage }}",
        "description": "{{ $seoDescription }}",
        "offers": {
          "@@type": "Offer",
          "price": "0",
          "priceCurrency": "USD",
          "description": "App gratuita para padres y estudiantes; planes para bares escolares y colegios."
        }
      }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="icon" type="image/png" href="/landing/assets/logo.png" />
    <link rel="apple-touch-icon" href="/landing/assets/logo.png" />
    <link rel="stylesheet" href="/landing/styles.css?v=21" />
  </head>
  <body>
    <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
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
          <a href="#roles">Para quién</a>
          <a href="#planes">Precios</a>
          <a href="#demo">Demo</a>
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

          <a class="btn btn-white btn-nav" href="#demo">Solicitar demo</a>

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
            <img src="/media/hero-bg.jpg" alt="" class="theme-only-dark" draggable="false" />
            <img src="/media/hero-bg-light.jpg" alt="" class="theme-only-light" draggable="false" />
            <div class="portal-glow-core"></div>
            <div class="portal-vignette"></div>
          </div>

          <!-- Centerpiece: Real Vertical Translucent Frosted-Glass Fruit Lunchbox + Glowing Portal Doorway -->
          <div class="portal-stage" id="portalStage" aria-hidden="true">
            <div class="lunchbox-3d" id="glassLonchera">
              <img
                src="/media/hero-lonchera-dark.jpg"
                alt="Lonchera escolar translúcida con frutas frescas"
                class="lunchbox-img theme-only-dark"
                draggable="false"
              />
              <img
                src="/media/hero-lonchera-light.jpg"
                alt="Lonchera escolar translúcida con frutas frescas"
                class="lunchbox-img theme-only-light"
                draggable="false"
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
                Sin Filas y con Menos Efectivo
              </h1>
              <div class="portal-ctas">
                <button type="button" class="btn btn-white" id="heroEnterBtn">Ver funciones</button>
                <a class="btn btn-outline-glass" href="#demo">Solicitar demo</a>
              </div>
            </div>

            <div class="portal-right" id="portalRight">
              <p>
                Mi Lonchera conecta a familias, bares escolares y colegios en
                una sola plataforma. Pedidos anticipados con QR, control de
                alergias, billetera prepagada (y registro de efectivo en caja)
                en tiempo real.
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
                  src="/media/hero-lonchera-dark.jpg"
                  alt=""
                  class="scene2-lonchera theme-only-dark"
                  draggable="false"
                />
                <img
                  src="/media/hero-lonchera-light.jpg"
                  alt=""
                  class="scene2-lonchera theme-only-light"
                  draggable="false"
                />
              </div>

              <div class="scene2-mid-right">
                <h2 class="scene2-heading">Antes Del Recreo</h2>
              </div>

              <div class="scene2-bottom-row">
                <div class="scene2-bottom-left">
                  <p>
                    Arma la lonchera desde casa o antes del recreo. Paga con
                    billetera prepagada (o efectivo en mostrador) y retira en
                    segundos mostrando el pase o carnet QR.
                  </p>
                  <div class="scene2-actions">
                    <a class="btn btn-primary" href="#demo">Solicitar demo gratis</a>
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

      <!-- KEY GUARANTEES BAND (Concrete, verifiable facts) -->
      <section class="metrics-band" id="metricas" aria-label="Pilares de Mi Lonchera">
        <div class="container metrics-grid">
          <div class="metric-item reveal" data-delay="0">
            <span class="metric-value">3 frentes</span>
            <span class="metric-label">Familia, Bar escolar y Colegio conectados en tiempo real</span>
          </div>
          <div class="metric-item reveal" data-delay="90">
            <span class="metric-value">1 escaneo</span>
            <span class="metric-label">Retiro y cobro ágil con pase digital o carnet QR impreso</span>
          </div>
          <div class="metric-item reveal" data-delay="180">
            <span class="metric-value">Trazable</span>
            <span class="metric-label">Historial completo de consumos, alergias, recargas y cierres</span>
          </div>
          <div class="metric-item reveal" data-delay="270">
            <span class="metric-value">LOPDP</span>
            <span class="metric-label">Datos de menores bajo consentimiento del tutor (Ecuador)</span>
          </div>
        </div>
      </section>

      <!-- ASYMMETRIC BENTO EDITORIAL FEATURES -->
      <section class="section" id="funciones">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Alimentación saludable y operación sin caos</span>
            <h2>Mucho más que pedir comida: tranquilidad para familias y control para el colegio.</h2>
            <p>
              Fomentamos hábitos saludables con bloqueo de alérgenos y normativa
              nutricional institucional, mientras reducimos el efectivo en manos
              de los niños y ordenamos los recreos.
            </p>
          </div>

          <div class="bento-grid">
            <article class="bento-card bento-wide spotlight-card reveal" data-delay="0">
              <div class="bento-copy">
                <div class="bento-top-meta">
                  <span class="bento-tag tag-leaf">Retiro QR instantáneo</span>
                  <span class="bento-index" aria-hidden="true">01</span>
                </div>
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
              <div class="bento-media bento-media-wide">
                <img
                  src="/media/showcase-qr.jpg"
                  alt="Pase digital QR translúcido de Mi Lonchera"
                  loading="lazy"
                  draggable="false"
                />
                <span class="media-badge">
                  <span class="media-dot" aria-hidden="true"></span>
                  Sincronizado en vivo
                </span>
              </div>
            </article>

            <article class="bento-card spotlight-card reveal" data-delay="80">
              <div class="bento-media bento-media-card">
                <img
                  src="/media/showcase-guardian.jpg"
                  alt="Escudo y billetera de control familiar"
                  loading="lazy"
                  draggable="false"
                />
                <span class="media-badge">Billetera prepagada</span>
              </div>
              <div class="bento-copy">
                <div class="bento-top-meta">
                  <span class="bento-tag tag-emerald">Control familiar</span>
                  <span class="bento-index" aria-hidden="true">02</span>
                </div>
                <h3>Billetera prepagada, alergias y hábitos</h3>
                <p>
                  Recarga semanal o mensual sin comisiones por cada snack. Fija
                  topes diarios, horarios permitidos, bloquea alérgenos y revisa
                  el gráfico nutricional de tus hijos.
                </p>
              </div>
            </article>

            <article class="bento-card spotlight-card reveal" data-delay="160">
              <div class="bento-media bento-media-card">
                <img
                  src="/media/showcase-badge.jpg"
                  alt="Carnet escolar translúcido con QR"
                  loading="lazy"
                  draggable="false"
                />
                <span class="media-badge">Cero celulares</span>
              </div>
              <div class="bento-copy">
                <div class="bento-top-meta">
                  <span class="bento-tag tag-honey">Sin necesidad de celular</span>
                  <span class="bento-index" aria-hidden="true">03</span>
                </div>
                <h3>Carnet QR seguro para niños sin celular</h3>
                <p>
                  ¿Colegio sin celulares? El tutor programa la pre-orden desde
                  casa y el estudiante solo muestra su carnet QR impreso en el
                  mostrador para pagar o retirar. ¿Perdió el carnet? El tutor
                  bloquea las compras al instante desde su app y el cajero
                  verifica nombre, curso y estado activo antes de cobrar.
                </p>
              </div>
            </article>

            <article class="bento-card bento-wide bento-reverse spotlight-card reveal" data-delay="80">
              <div class="bento-copy">
                <div class="bento-top-meta">
                  <span class="bento-tag tag-leaf">Terminal POS &amp; Finanzas</span>
                  <span class="bento-index" aria-hidden="true">04</span>
                </div>
                <h3>Caja ultrarrápida con arqueo y gráficos</h3>
                <p>
                  Un punto de venta rápido para el mostrador: cobra con
                  billetera prepagada, cargo a mensualidad escolar o efectivo
                  con cálculo automático de vuelto, comprobantes y cierre
                  diario.
                </p>
                <ul class="check-list">
                  <li>Gráfico interactivo de ventas y margen estimado</li>
                  <li>Escáner integrado de carnet estudiantil y pase QR</li>
                  <li>Exportación de arqueo diario por WhatsApp o correo</li>
                </ul>
              </div>
              <div class="bento-media bento-media-wide">
                <img
                  src="/media/showcase-pos.jpg"
                  alt="Terminal POS contactless de Mi Lonchera"
                  loading="lazy"
                  draggable="false"
                />
                <span class="media-badge">Arqueo en 1 toque</span>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- INTERACTIVE 3-STAKEHOLDER ECOSYSTEM (Familia, Bar, Colegio) -->
      <section class="section section-tinted" id="roles">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Pensada para toda la comunidad</span>
            <h2>Una solución clara para Familia, Bar y Colegio.</h2>
            <p>
              Sin jerga técnica innecesaria: cada grupo recibe las herramientas
              exactas que necesita para su día a día escolar.
            </p>
          </div>

          <div class="roles-switcher reveal" id="rolesSwitcher" role="tablist" aria-label="Para quién es Mi Lonchera">
            <span class="roles-indicator" id="rolesIndicator" aria-hidden="true"></span>
            <button type="button" class="role-tab is-active" role="tab" aria-selected="true" data-role="family">
              Familia
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="bar">
              Bar escolar
            </button>
            <button type="button" class="role-tab" role="tab" aria-selected="false" data-role="school">
              Colegio
            </button>
          </div>

          <div class="role-panel spotlight-card reveal" id="rolePanel">
            <div class="role-visual">
              <img
                id="roleImage"
                src="/media/showcase-menu.jpg"
                alt="Experiencia para Familias en Mi Lonchera"
                draggable="false"
              />
            </div>
            <div class="role-content" id="roleContent">
              <span class="bento-tag tag-leaf" id="roleTag">Padres y Estudiantes</span>
              <h3 id="roleTitle">Alimentación saludable, control diario y retiro sin filas</h3>
              <p id="roleDesc">
                Los padres recargan la billetera escolar, fijan topes diarios,
                bloquean alérgenos y pueden dejar la pre-orden lista desde casa.
                Los estudiantes retiran con su pase QR o carnet impreso sin
                necesitar celular.
              </p>
              <div class="role-kpis" id="roleKpis">
                <div class="role-kpi">
                  <strong>$0</strong>
                  <span>App gratuita para familias</span>
                </div>
                <div class="role-kpi">
                  <strong>Carnet QR</strong>
                  <span>Funciona sin celular</span>
                </div>
              </div>
              <ul class="check-list" id="roleBullets">
                <li>Menú saludable con combos del día, favoritos y filtros de saldo</li>
                <li>Bloqueo de alergias, horarios permitidos y alertas en cada compra</li>
                <li>Consentimiento del representante y privacidad de menores (LOPDP)</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <!-- REAL APP IN ACTION GALLERY -->
      <section class="section" id="app-real">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Capturas reales de la app</span>
            <h2>Diseñada con estándar nativo para iOS y Android.</h2>
            <p>
              Así se ve Mi Lonchera funcionando en tiempo real: rápida para el
              recreo, clara para los padres y precisa para la caja del bar.
            </p>
          </div>

          <div class="screens-grid">
            <figure class="screen-shot reveal" data-delay="0">
              <div class="phone-frame">
                <img
                  src="/media/screen-menu.jpg?v=2"
                  alt="Captura real del Menú de hoy y Combo recreo saludable"
                  class="theme-only-dark"
                  loading="lazy"
                  draggable="false"
                />
                <img
                  src="/media/screen-menu-light.jpg"
                  alt="Captura real del Menú de hoy y Combo recreo saludable en modo claro"
                  class="theme-only-light"
                  loading="lazy"
                  draggable="false"
                />
              </div>
              <figcaption>
                <strong>Menú saludable</strong>
                <span>Combos del día, sugeridos populares y filtros rápidos</span>
              </figcaption>
            </figure>

            <figure class="screen-shot reveal" data-delay="90">
              <div class="phone-frame">
                <img
                  src="/media/screen-controls.jpg?v=2"
                  alt="Captura real de Control parental: límites, horarios y alertas"
                  class="theme-only-dark"
                  loading="lazy"
                  draggable="false"
                />
                <img
                  src="/media/screen-controls-light.jpg"
                  alt="Captura real de Control parental en modo claro"
                  class="theme-only-light"
                  loading="lazy"
                  draggable="false"
                />
              </div>
              <figcaption>
                <strong>Control parental</strong>
                <span>Topes diarios, alertas de saldo y horarios permitidos</span>
              </figcaption>
            </figure>

            <figure class="screen-shot reveal" data-delay="180">
              <div class="phone-frame">
                <img
                  src="/media/screen-pos.jpg?v=2"
                  alt="Captura real de Finanzas POS con gráfica interactiva"
                  class="theme-only-dark"
                  loading="lazy"
                  draggable="false"
                />
                <img
                  src="/media/screen-pos-light.jpg"
                  alt="Captura real de Finanzas POS en modo claro"
                  class="theme-only-light"
                  loading="lazy"
                  draggable="false"
                />
              </div>
              <figcaption>
                <strong>Finanzas POS</strong>
                <span>Ingresos del turno, ganancia estimada y gráfico interactivo</span>
              </figcaption>
            </figure>

            <figure class="screen-shot reveal" data-delay="270">
              <div class="phone-frame">
                <img
                  src="/media/screen-finance.jpg?v=2"
                  alt="Captura real de Reportes y finanzas para Rectorado"
                  class="theme-only-dark"
                  loading="lazy"
                  draggable="false"
                />
                <img
                  src="/media/screen-finance-light.jpg"
                  alt="Captura real de Reportes y finanzas para Rectorado en modo claro"
                  class="theme-only-light"
                  loading="lazy"
                  draggable="false"
                />
              </div>
              <figcaption>
                <strong>Panel de Rectorado</strong>
                <span>Comparativa multi-bar, distribución y liquidación a bares</span>
              </figcaption>
            </figure>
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

          <div class="steps-wrap" id="stepsWrap">
            <div class="steps-rail" aria-hidden="true">
              <div class="steps-rail-fill"></div>
            </div>

            <div class="steps-grid">
              <div class="step-card reveal" data-delay="0">
                <span class="step-node">01</span>
                <h3>Configura el menú y recarga saldo</h3>
                <p>
                  El bar carga sus productos en dólares (o moneda local) y los
                  padres recargan la billetera escolar semanal o mensualmente.
                </p>
              </div>
              <div class="step-card reveal" data-delay="120">
                <span class="step-node">02</span>
                <h3>Pedido anticipado o carnet QR</h3>
                <p>
                  El estudiante pide desde su celular o el tutor programa la
                  lonchera desde casa. Para niños pequeños basta su carnet QR.
                </p>
              </div>
              <div class="step-card reveal" data-delay="240">
                <span class="step-node">03</span>
                <h3>Escaneo en 1 toque y cierre diario</h3>
                <p>
                  El operador o cajero valida el QR en segundos, el saldo se
                  descuenta automáticamente y el reporte del día queda listo.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- TRANSPARENT PRICING & LOPDP TRUST -->
      <section class="section section-tinted" id="planes">
        <div class="container">
          <div class="section-head reveal">
            <span class="eyebrow">Precios transparentes · Sin sorpresas</span>
            <h2>Quién paga y cuánto cuesta implementar Mi Lonchera.</h2>
            <p>
              Las familias usan la app gratis. La suscripción la cubre el bar
              escolar o la institución educativa, sin comisiones por cada snack.
            </p>
          </div>

          <div class="pricing-grid">
            <div class="pricing-col reveal" data-delay="0">
              <span class="bento-tag tag-leaf">Para Familias</span>
              <h3>Padres y Estudiantes</h3>
              <div class="pricing-amount">
                <strong>$0</strong>
                <span>/ siempre gratis</span>
              </div>
              <p>
                Uso completo para padres y estudiantes sin costos de suscripción
                ni recargos ocultos en cada compra.
              </p>
              <ul class="check-list">
                <li>Pedidos anticipados, favoritos y carnet QR escolar</li>
                <li>Topes diarios, horarios permitidos y bloqueo de alergias</li>
                <li>Historial de consumos y alertas de saldo en tiempo real</li>
              </ul>
            </div>

            <div class="pricing-col pricing-featured reveal" data-delay="90">
              <span class="bento-tag tag-emerald">Para bares escolares</span>
              <h3>Plan Bar Escolar</h3>
              <div class="pricing-amount">
                <strong>$29</strong>
                <span>/ mes + IVA · sin contrato mínimo</span>
              </div>
              <p>
                Tarifa mensual fija y accesible por bar, sin permanencia
                obligatoria ni comisiones por cada snack vendido.
              </p>
              <ul class="check-list">
                <li>Cola de cocina en tiempo real y entrega con escáner QR</li>
                <li>Caja POS (billetera prepagada, mensualidad y efectivo con vuelto)</li>
                <li>Catálogo, inventario, arqueo diario y reportes de margen</li>
              </ul>
            </div>

            <div class="pricing-col reveal" data-delay="180">
              <span class="bento-tag tag-honey">Institucional · Multi-bar</span>
              <h3>Plan Colegio / Rectorado</h3>
              <div class="pricing-amount">
                <strong>A medida</strong>
                <span>/ según matrícula</span>
              </div>
              <p>
                Para colegios con varios bares que buscan control nutricional,
                horarios oficiales y conciliación financiera centralizada.
              </p>
              <ul class="check-list">
                <li>Gestión multi-bar, credenciales de personal y pausa global</li>
                <li>Carga masiva CSV de alumnos y tutores + carnets QR</li>
                <li>Liquidación mensual por bar y soporte prioritario</li>
              </ul>
            </div>
          </div>

          <!-- Honest Trust, Founding Schools Program & LOPDP -->
          <div class="trust-strip reveal">
            <div class="trust-item">
              <span class="trust-label">Diseñada considerando la LOPDP · Ecuador</span>
              <h4>Datos de menores bajo consentimiento del representante</h4>
              <p>
                Las cuentas de estudiantes, alergias y consumos solo operan bajo
                autorización del tutor o del colegio, con derecho de acceso y
                eliminación definitiva. <a href="/privacidad">Leer Política de Privacidad →</a>
              </p>
            </div>
            <div class="trust-item">
              <span class="trust-label">Programa Colegios Fundadores · Año lectivo 2027-2028</span>
              <h4>30 días de piloto guiado y acompañamiento directo</h4>
              <p>
                Desarrollado en Ecuador para colegios de Latinoamérica. Estamos
                abriendo cupos para colegios fundadores con puesta en marcha
                asistida, capacitación al bar y soporte directo por WhatsApp.
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- DEMO CTA & INTERACTIVE FORM -->
      <section class="section section-cta" id="demo">
        <div class="container cta-grid">
          <div class="cta-copy reveal">
            <span class="eyebrow">Demo para colegios y bares</span>
            <h2>Lleva Mi Lonchera a tu colegio este año lectivo.</h2>
            <p>
              Arranca con una demo guiada sin costos de instalación. Te
              acompañamos en la carga del menú, capacitación al equipo del bar y
              lanzamiento con las familias.
            </p>
            <div class="cta-highlights">
              <div class="cta-highlight-row">
                <span class="cta-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                  <strong>Modelo híbrido sin sorpresas</strong>
                  <span>App 100% gratuita para padres y estudiantes.</span>
                </div>
              </div>
              <div class="cta-highlight-row">
                <span class="cta-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                  <strong>Puesta en marcha guiada en pocos días</strong>
                  <span>Te acompañamos con catálogo, horarios de recreo, carga de alumnos y carnets QR.</span>
                </div>
              </div>
            </div>

            <div class="cta-wa-row">
              <a
                class="btn btn-whatsapp"
                href="{{ $waHref }}"
                target="_blank"
                rel="noopener noreferrer"
              >
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <path d="M20.52 3.48A11.82 11.82 0 0 0 12.06 0C5.47 0 .12 5.35.12 11.94c0 2.1.55 4.16 1.6 5.97L0 24l6.26-1.64a11.9 11.9 0 0 0 5.8 1.48h.01c6.59 0 11.94-5.35 11.94-11.94 0-3.19-1.24-6.19-3.49-8.42Zm-8.46 18.35h-.01a9.9 9.9 0 0 1-5.05-1.38l-.36-.21-3.71.97.99-3.62-.24-.37a9.92 9.92 0 0 1-1.52-5.28c0-5.47 4.45-9.92 9.92-9.92 2.65 0 5.14 1.03 7.01 2.91a9.86 9.86 0 0 1 2.9 7.01c0 5.47-4.45 9.89-9.93 9.89Zm5.44-7.43c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
                </svg>
                <span>Escribir por WhatsApp</span>
              </a>
            </div>
          </div>

          <form class="pilot-form spotlight-card reveal" data-delay="120" id="pilotForm" novalidate>
            <h3>Solicitar demo</h3>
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
                <label id="contactRoleLabel" for="contactRoleTrigger">Tu rol</label>
                <div class="custom-select" id="roleSelect" data-value="concesionario">
                  <input type="hidden" id="contactRole" name="contactRole" value="concesionario" />
                  <button
                    type="button"
                    class="custom-select-trigger"
                    id="contactRoleTrigger"
                    role="combobox"
                    aria-labelledby="contactRoleLabel"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="contactRoleListbox"
                  >
                    <span class="custom-select-value" id="contactRoleValue">Administrador de bar</span>
                    <svg class="custom-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="m6 9 6 6 6-6" />
                    </svg>
                  </button>
                  <ul
                    class="custom-select-menu"
                    id="contactRoleListbox"
                    role="listbox"
                    aria-labelledby="contactRoleLabel"
                  >
                    <li role="option" class="custom-select-option is-selected" aria-selected="true" data-value="concesionario" tabindex="-1">
                      <span>Administrador de bar</span>
                      <svg class="option-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7" /></svg>
                    </li>
                    <li role="option" class="custom-select-option" aria-selected="false" data-value="colegio" tabindex="-1">
                      <span>Rectorado / Colegio</span>
                      <svg class="option-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7" /></svg>
                    </li>
                    <li role="option" class="custom-select-option" aria-selected="false" data-value="padre" tabindex="-1">
                      <span>Padre / Comité</span>
                      <svg class="option-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7" /></svg>
                    </li>
                  </ul>
                </div>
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
                <path class="success-check" d="m8 12.5 2.5 2.5L16 9.5" />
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
          Mi Lonchera · Desarrollado en Ecuador para colegios de Latinoamérica · Diseñada considerando la LOPDP.
        </p>
        <div class="footer-links">
          <a href="#funciones">Funciones</a>
          <a href="#roles">Para quién</a>
          <a href="#planes">Precios</a>
          <a href="/privacidad">Privacidad</a>
          <a href="/terminos">Términos</a>
          <a href="#demo">Contacto</a>
        </div>
      </div>
    </footer>

    <a
      class="wa-float"
      href="{{ $waHref }}"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Consultar por WhatsApp"
      title="Hablar por WhatsApp"
    >
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M20.52 3.48A11.82 11.82 0 0 0 12.06 0C5.47 0 .12 5.35.12 11.94c0 2.1.55 4.16 1.6 5.97L0 24l6.26-1.64a11.9 11.9 0 0 0 5.8 1.48h.01c6.59 0 11.94-5.35 11.94-11.94 0-3.19-1.24-6.19-3.49-8.42Zm-8.46 18.35h-.01a9.9 9.9 0 0 1-5.05-1.38l-.36-.21-3.71.97.99-3.62-.24-.37a9.92 9.92 0 0 1-1.52-5.28c0-5.47 4.45-9.92 9.92-9.92 2.65 0 5.14 1.03 7.01 2.91a9.86 9.86 0 0 1 2.9 7.01c0 5.47-4.45 9.89-9.93 9.89Zm5.44-7.43c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/>
      </svg>
      <span>WhatsApp</span>
    </a>

    <script src="/landing/script.js?v=22"></script>
  </body>
</html>
