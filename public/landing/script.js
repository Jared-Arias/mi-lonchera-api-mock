(() => {
  const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  ).matches;

  /* ---------- Theme Toggle ---------- */
  const html = document.documentElement;
  const themeToggle = document.getElementById("themeToggle");
  const savedTheme = localStorage.getItem("ml-landing-theme");
  if (savedTheme === "light" || savedTheme === "dark") {
    html.setAttribute("data-theme", savedTheme);
  }

  themeToggle?.addEventListener("click", () => {
    const next = html.getAttribute("data-theme") === "dark" ? "light" : "dark";
    html.setAttribute("data-theme", next);
    localStorage.setItem("ml-landing-theme", next);
  });

  /* ---------- Mobile Nav ---------- */
  const menuToggle = document.getElementById("menuToggle");
  const navLinks = document.getElementById("navLinks");
  menuToggle?.addEventListener("click", () => {
    const open = navLinks?.classList.toggle("is-open");
    menuToggle.setAttribute("aria-expanded", String(Boolean(open)));
  });
  navLinks?.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      navLinks.classList.remove("is-open");
      menuToggle?.setAttribute("aria-expanded", "false");
    });
  });

  /* ---------- Auto-Portal Transition on Slight Scroll + 3D Idle Float ---------- */
  const portalHero = document.getElementById("portalHero");
  const glassLonchera = document.getElementById("glassLonchera");
  const nextSection = document.getElementById("metricas");
  const heroEnterBtn = document.getElementById("heroEnterBtn");
  const heroScrollHint = document.getElementById("heroScrollHint");

  if (!prefersReducedMotion && portalHero && glassLonchera) {
    let targetTiltX = 0;
    let targetTiltY = 0;
    let currentTiltX = 0;
    let currentTiltY = 0;
    let time = 0;
    let isTransitioning = false;
    let hasEntered = false;
    let touchStartY = 0;

    const triggerAutoPortal = (targetEl) => {
      if (isTransitioning || hasEntered) return;
      isTransitioning = true;
      hasEntered = true;
      portalHero.classList.add("is-entering");

      // Let the vertical glass lunchbox fly smoothly through the camera,
      // then glide effortlessly to the next section
      window.setTimeout(() => {
        const dest = targetEl || nextSection;
        dest?.scrollIntoView({ behavior: "smooth", block: "start" });
      }, 480);

      window.setTimeout(() => {
        isTransitioning = false;
      }, 1050);
    };

    // Slight downward wheel while in the top hero automatically runs the full portal transition
    window.addEventListener(
      "wheel",
      (event) => {
        if (window.scrollY < 40 && event.deltaY > 14 && !hasEntered) {
          event.preventDefault();
          triggerAutoPortal(nextSection);
        }
      },
      { passive: false }
    );

    // Slight upward swipe on touch devices
    portalHero.addEventListener(
      "touchstart",
      (event) => {
        touchStartY = event.touches[0]?.clientY ?? 0;
      },
      { passive: true }
    );

    portalHero.addEventListener(
      "touchmove",
      (event) => {
        const dy = touchStartY - (event.touches[0]?.clientY ?? touchStartY);
        if (window.scrollY < 40 && dy > 24 && !hasEntered) {
          event.preventDefault();
          triggerAutoPortal(nextSection);
        }
      },
      { passive: false }
    );

    // Clicking "Ver funciones" or "Desliza para entrar" triggers the same cinematic portal
    heroEnterBtn?.addEventListener("click", () => {
      triggerAutoPortal(document.getElementById("funciones"));
    });
    heroScrollHint?.addEventListener("click", () => {
      triggerAutoPortal(nextSection);
    });

    // Reset hero cleanly if the user scrolls back to the very top
    window.addEventListener(
      "scroll",
      () => {
        if (window.scrollY <= 8 && hasEntered && !isTransitioning) {
          hasEntered = false;
          portalHero.classList.remove("is-entering");
        }
      },
      { passive: true }
    );

    // Subtle 3D tilt parallax on mouse move over hero
    portalHero.addEventListener("pointermove", (event) => {
      if (event.pointerType !== "mouse") return;
      const nx = (event.clientX / window.innerWidth - 0.5) * 2;
      const ny = (event.clientY / window.innerHeight - 0.5) * 2;
      targetTiltY = nx * 11;
      targetTiltX = -ny * 8;
    });

    portalHero.addEventListener("pointerleave", () => {
      targetTiltX = 0;
      targetTiltY = 0;
    });

    const tick = () => {
      time += 0.016;
      currentTiltX += (targetTiltX - currentTiltX) * 0.09;
      currentTiltY += (targetTiltY - currentTiltY) * 0.09;

      const floatY = Math.sin(time * 1.45) * 6;
      const rotY = -9 + currentTiltY;
      const rotX = currentTiltX;
      glassLonchera.style.transform = `translate3d(0, ${floatY.toFixed(2)}px, 0) rotateY(${rotY.toFixed(2)}deg) rotateX(${rotX.toFixed(2)}deg)`;

      window.requestAnimationFrame(tick);
    };

    window.requestAnimationFrame(tick);
  } else {
    heroEnterBtn?.addEventListener("click", () => {
      document.getElementById("funciones")?.scrollIntoView({ behavior: "smooth" });
    });
    heroScrollHint?.addEventListener("click", () => {
      nextSection?.scrollIntoView({ behavior: "smooth" });
    });
  }

  /* ---------- Interactive 5-Role Switcher ---------- */
  const ROLES = {
    student: {
      tag: "Experiencia Estudiante",
      tagClass: "tag-leaf",
      title: "Pide tu recreo en segundos y retira sin hacer fila",
      desc: "Explora combos del día, guarda tus comidas favoritas, filtra según tu saldo disponible y muestra tu pase QR animado en el mostrador.",
      image: "/landing/assets/feature-menu.jpg",
      bullets: [
        "Menú visual con sugeridos, favoritos y combos del día",
        "Línea de tiempo en vivo hasta que el pedido esté listo",
        "Carnet QR digital y repetición de último pedido en 1 toque",
      ],
    },
    guardian: {
      tag: "Control Familiar · Tutor",
      tagClass: "tag-emerald",
      title: "Tranquilidad total sobre lo que comen y gastan tus hijos",
      desc: "Administra la billetera escolar desde tu teléfono, define topes diarios, horarios permitidos y haz pre-órdenes para hijos pequeños sin celular.",
      image: "/landing/assets/feature-control.jpg",
      bullets: [
        "Gráfico interactivo de consumos y resumen nutricional por categoría",
        "Bloqueo de alergias y alimentos restringidos en el bar",
        "Pre-orden del tutor, historial de recargas y alertas de saldo bajo",
      ],
    },
    pos: {
      tag: "Terminal Caja POS",
      tagClass: "tag-leaf",
      title: "Cobra en segundos a consumidor final o a la cuenta del alumno",
      desc: "Diseñado para horas pico de recreo: catálogo táctil, selector buscable de estudiantes, escaneo de carnet QR, vuelto automático y cierre diario.",
      image: "/landing/assets/feature-pos.jpg",
      bullets: [
        "Escáner de carnet QR escolar para cobrar sin buscar nombres",
        "Gráfico financiero interactivo, margen estimado y arqueo exportable",
        "Validación de entregas QR y comprobantes del turno",
      ],
    },
    operator: {
      tag: "Operación de Cocina & Barra",
      tagClass: "tag-honey",
      title: "Cola de pedidos en tiempo real y entrega en 1 toque",
      desc: "Recibe pedidos al instante por WebSockets, actualiza el estado de preparación, controla stock de agotados y entrega escaneando el QR.",
      image: "/landing/assets/feature-qr.jpg",
      bullets: [
        "Bandeja en vivo separada por Pendientes, En preparación y Listos",
        "Escáner QR con linterna y lista rápida de entrega en mostrador",
        "Interruptor instantáneo para marcar productos agotados",
      ],
    },
    admin: {
      tag: "Administración del Bar",
      tagClass: "tag-emerald",
      title: "Control total de catálogo, ingresos y operación diaria",
      desc: "Supervisa ventas en efectivo y mensualidad, abre o cierra el bar, edita precios en multimoneda y exporta el reporte diario al instante.",
      image: "/landing/assets/feature-favorites.jpg",
      bullets: [
        "KPIs de facturación, top productos más vendidos y anulaciones",
        "Edición rápida de catálogo, precios e inventario en dólares",
        "Exportación del reporte diario lista para compartir",
      ],
    },
  };

  const roleTabs = document.querySelectorAll(".role-tab");
  const roleImage = document.getElementById("roleImage");
  const roleTag = document.getElementById("roleTag");
  const roleTitle = document.getElementById("roleTitle");
  const roleDesc = document.getElementById("roleDesc");
  const roleBullets = document.getElementById("roleBullets");

  roleTabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      const key = tab.getAttribute("data-role");
      const data = key ? ROLES[key] : null;
      if (!data) return;

      roleTabs.forEach((t) => {
        t.classList.remove("is-active");
        t.setAttribute("aria-selected", "false");
      });
      tab.classList.add("is-active");
      tab.setAttribute("aria-selected", "true");

      if (roleTag) {
        roleTag.textContent = data.tag;
        roleTag.className = `bento-tag ${data.tagClass}`;
      }
      if (roleTitle) roleTitle.textContent = data.title;
      if (roleDesc) roleDesc.textContent = data.desc;
      if (roleImage) {
        roleImage.style.opacity = "0.25";
        window.setTimeout(() => {
          roleImage.setAttribute("src", data.image);
          roleImage.setAttribute("alt", data.title);
          roleImage.style.opacity = "1";
        }, 120);
      }
      if (roleBullets) {
        roleBullets.innerHTML = data.bullets
          .map((item) => `<li>${item}</li>`)
          .join("");
      }
    });
  });

  /* ---------- Scroll Reveal ---------- */
  if (!prefersReducedMotion && "IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.14 }
    );
    document.querySelectorAll(".reveal").forEach((el) => observer.observe(el));
  } else {
    document
      .querySelectorAll(".reveal")
      .forEach((el) => el.classList.add("is-visible"));
  }

  /* ---------- Pilot Request Form ---------- */
  const pilotForm = document.getElementById("pilotForm");
  const formError = document.getElementById("formError");
  const formSuccess = document.getElementById("formSuccess");
  const submitBtn = document.getElementById("submitBtn");

  pilotForm?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!(pilotForm instanceof HTMLFormElement) || !submitBtn) return;

    const school = pilotForm.schoolName.value.trim();
    const contact = pilotForm.contactName.value.trim();
    const email = pilotForm.contactEmail.value.trim();

    if (!school || !contact || !email) {
      if (formError) {
        formError.textContent =
          "Completa el nombre del colegio, tu nombre y un correo o WhatsApp de contacto.";
        formError.hidden = false;
      }
      return;
    }

    if (formError) formError.hidden = true;
    submitBtn.setAttribute("disabled", "true");
    submitBtn.textContent = "Enviando solicitud...";

    window.setTimeout(() => {
      submitBtn.removeAttribute("disabled");
      submitBtn.textContent = "Solicitar demostración";
      if (formSuccess) formSuccess.hidden = false;
      pilotForm.reset();
    }, 600);
  });
})();
