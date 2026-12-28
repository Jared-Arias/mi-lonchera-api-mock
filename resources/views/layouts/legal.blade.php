@php
  $rawUrl = rtrim(url('/'), '/');
  $host = strtolower((string) parse_url($rawUrl, PHP_URL_HOST));
  $isLocalHost = in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test');
  $siteUrl = $isLocalHost ? $rawUrl : preg_replace('/^http:/i', 'https:', $rawUrl);
  $canonical = $siteUrl . $pagePath;
  $ogImage = $siteUrl . '/landing/assets/og-share.jpg';
@endphp
<!doctype html>
<html lang="es" data-theme="dark">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>{{ $seoTitle }} — Mi Lonchera</title>
    <meta name="description" content="{{ $seoDescription }}" />
    <meta name="robots" content="noindex, nofollow" />
    <link rel="canonical" href="{{ $canonical }}" />

    <meta name="theme-color" content="#0b0d0e" media="(prefers-color-scheme: dark)" />
    <meta name="theme-color" content="#f8f7f3" media="(prefers-color-scheme: light)" />

    <meta property="og:type" content="website" />
    <meta property="og:locale" content="es_ES" />
    <meta property="og:site_name" content="Mi Lonchera" />
    <meta property="og:url" content="{{ $canonical }}" />
    <meta property="og:title" content="{{ $seoTitle }} — Mi Lonchera" />
    <meta property="og:description" content="{{ $seoDescription }}" />
    <meta property="og:image" content="{{ $ogImage }}" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $seoTitle }} — Mi Lonchera" />
    <meta name="twitter:description" content="{{ $seoDescription }}" />
    <meta name="twitter:image" content="{{ $ogImage }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="icon" type="image/png" href="/landing/assets/logo.png" />
    <link rel="apple-touch-icon" href="/landing/assets/logo.png" />
    <link rel="stylesheet" href="/landing/styles.css?v=22" />
  </head>
  <body class="legal-page">
    <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
    <a class="skip-link" href="#contenido">Saltar al contenido principal</a>

    <header class="nav-shell" id="top">
      <nav class="nav-grid" aria-label="Navegación principal">
        <a class="brand-wordmark" href="/" aria-label="Mi Lonchera Inicio">
          <img src="/landing/assets/logo.png" alt="" width="28" height="28" />
          <span>MI LONCHERA</span>
        </a>

        <div class="nav-pill" id="navLinks">
          <a href="/">Inicio</a>
          <a href="/privacidad" class="{{ $pagePath === '/privacidad' ? 'is-active' : '' }}">Privacidad</a>
          <a href="/terminos" class="{{ $pagePath === '/terminos' ? 'is-active' : '' }}">Términos</a>
          <a href="/#demo">Demo</a>
        </div>

        <div class="nav-right">
          <button
            type="button"
            class="nav-glass-btn"
            id="themeToggle"
            aria-label="Cambiar tema claro u oscuro"
            title="Cambiar tema"
          >
            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="4" />
              <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
            <span class="nav-theme-label">Tema</span>
          </button>

          <a class="btn btn-white btn-nav" href="/#demo">Solicitar demo</a>

          <button
            type="button"
            class="nav-glass-btn mobile-menu-btn"
            id="menuToggle"
            aria-label="Abrir menú"
            aria-expanded="false"
            aria-controls="navLinks"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
          </button>
        </div>
      </nav>
    </header>

    <main id="contenido" class="legal-main">
      <section class="legal-hero">
        <div class="container legal-container">
          <a class="legal-back" href="/">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M19 12H5M12 19l-7-7 7-7" />
            </svg>
            <span>Volver a Mi Lonchera</span>
          </a>

          <span class="eyebrow">{{ $eyebrow }}</span>
          <h1>{{ $heading }}</h1>
          <p class="legal-lead">{{ $lead }}</p>
          <p class="legal-meta">Última actualización · Diciembre 2026 · Plataforma iOS y Android</p>
        </div>
      </section>

      <section class="legal-body">
        <div class="container legal-container">
          <div class="legal-list">
            @foreach ($sections as $section)
              <article class="legal-item reveal" data-delay="{{ $loop->index * 60 }}">
                <div class="legal-item-head">
                  <span class="legal-num">{{ $section['number'] }}</span>
                  <h2>{{ $section['title'] }}</h2>
                </div>
                <p>{{ $section['body'] }}</p>
              </article>
            @endforeach
          </div>

          <div class="legal-footer-cta reveal">
            <div>
              <span class="eyebrow">{{ $otherEyebrow }}</span>
              <h3>{{ $otherTitle }}</h3>
            </div>
            <div class="legal-cta-actions">
              <a class="btn btn-secondary-subtle" href="{{ $otherHref }}">{{ $otherLabel }}</a>
              <a class="btn btn-primary" href="/#demo">Solicitar demo</a>
            </div>
          </div>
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
          © {{ date('Y') }} Mi Lonchera. Todos los derechos reservados. · Plataforma escolar para iOS y Android.
        </p>
        <div class="footer-links">
          <a href="/#funciones">Funciones</a>
          <a href="/#roles">Roles</a>
          <a href="/privacidad">Privacidad</a>
          <a href="/terminos">Términos</a>
          <a href="/#demo">Contacto</a>
        </div>
      </div>
    </footer>

    <script src="/landing/script.js?v=23"></script>
  </body>
</html>
