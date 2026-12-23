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

  /* ---------- Portale Scroll-Through-The-Lonchera Effect ---------- */
  const portalHero = document.getElementById("portalHero");
  const portalStage = document.getElementById("portalStage");
  const portalCopy = document.getElementById("portalCopy");
  const portalBackdrop = document.getElementById("portalBackdrop");
  const scrollCue = document.getElementById("scrollCue");
  const loncheraFrame = document.getElementById("loncheraFrame");

  if (!prefersReducedMotion && portalHero && portalStage && portalCopy) {
    let ticking = false;

    const updatePortal = () => {
      ticking = false;
      const rect = portalHero.getBoundingClientRect();
      const scrollable = Math.max(1, portalHero.offsetHeight - window.innerHeight);
      const progress = Math.max(0, Math.min(1, -rect.top / scrollable));

      // Fly through the glowing lonchera as the user scrolls
      const scale = 1 + Math.pow(progress, 1.35) * 2.4;
      const liftY = progress * -54;
      const stageOpacity =
        progress < 0.72 ? 1 : Math.max(0, 1 - (progress - 0.72) / 0.28);

      portalStage.style.transform = `translate3d(0, ${liftY}px, 0) scale(${scale.toFixed(3)})`;
      portalStage.style.opacity = stageOpacity.toFixed(3);

      // Copy gently lifts and fades as you enter the portal
      const copyFade = Math.max(0, 1 - progress * 2.1);
      portalCopy.style.transform = `translate3d(0, ${(-progress * 44).toFixed(1)}px, 0)`;
      portalCopy.style.opacity = copyFade.toFixed(3);

      // Horizon backdrop subtle zoom-in
      if (portalBackdrop) {
        portalBackdrop.style.transform = `scale(${(1 + progress * 0.16).toFixed(3)})`;
      }

      if (scrollCue) {
        scrollCue.style.opacity = Math.max(0, 1 - progress * 4).toFixed(3);
      }
    };

    const onScroll = () => {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updatePortal);
      }
    };

    window.addEventListener("scroll", onScroll, { passive: true });
    updatePortal();

    // Subtle 3D tilt parallax on mouse move over hero
    portalHero.addEventListener("pointermove", (event) => {
      if (!loncheraFrame || event.pointerType !== "mouse") return;
      const nx = (event.clientX / window.innerWidth - 0.5) * 2;
      const ny = (event.clientY / window.innerHeight - 0.5) * 2;
      loncheraFrame.style.transform = `rotateY(${(nx * 10).toFixed(2)}deg) rotateX(${(-ny * 8).toFixed(2)}deg)`;
    });

    portalHero.addEventListener("pointerleave", () => {
      if (loncheraFrame) {
        loncheraFrame.style.transform = "rotateY(0deg) rotateX(0deg)";
      }
    });
  }

  /* ---------- Interactive 5-Role Switcher ---------- */
  const ROLES = {
    student: {
      tag: "Experiencia Estudiante",
      tagClass: "tag-leaf",
      title: "Pide tu recreo en segundos y retira sin hacer fila",
      desc: "Explora combos del dÃ­a, guarda tus comidas favoritas, filtra segÃºn tu saldo disponible y muestra tu pase QR animado en el mostrador.",
      image: "/landing/assets/feature-menu.jpg",
      bullets: [
        "MenÃº visual con sugeridos, favoritos y combos del dÃ­a",
        "LÃ­nea de tiempo en vivo hasta que el pedido estÃ© listo",
        "Carnet QR digital y repeticiÃ³n de Ãºltimo pedido en 1 toque",
      ],
    },
    guardian: {
      tag: "Control Familiar Â· Tutor",
      tagClass: "tag-emerald",
      title: "Tranquilidad total sobre lo que comen y gastan tus hijos",
      desc: "Administra la billetera escolar desde tu telÃ©fono, define topes diarios, horarios permitidos y haz pre-Ã³rdenes para hijos pequeÃ±os sin celular.",
      image: "/landing/assets/feature-control.jpg",
      bullets: [
        "GrÃ¡fico interactivo de consumos y resumen nutricional por categorÃ­a",
        "Bloqueo de alergias y alimentos restringidos en el bar",
        "Pre-orden del tutor, historial de recargas y alertas de saldo bajo",
      ],
    },
    pos: {
      tag: "Terminal Caja POS",
      tagClass: "tag-leaf",
      title: "Cobra en segundos a consumidor final o a la cuenta del alumno",
      desc: "DiseÃ±ado para horas pico de recreo: catÃ¡logo tÃ¡ctil, selector buscable de estudiantes, escaneo de carnet QR, vuelto automÃ¡tico y cierre diario.",
      image: "/landing/assets/feature-pos.jpg",
      bullets: [
        "EscÃ¡ner de carnet QR escolar para cobrar sin buscar nombres",
        "GrÃ¡fico financiero interactivo, margen estimado y arqueo exportable",
        "ValidaciÃ³n de entregas QR y comprobantes del turno",
      ],
    },
    operator: {
      tag: "OperaciÃ³n de Cocina & Barra",
      tagClass: "tag-honey",
      title: "Cola de pedidos en tiempo real y entrega en 1 toque",
      desc: "Recibe pedidos al instante por WebSockets, actualiza el estado de preparaciÃ³n, controla stock de agotados y entrega escaneando el QR.",
      image: "/landing/assets/feature-qr.jpg",
      bullets: [
        "Bandeja en vivo separada por Pendientes, En preparaciÃ³n y Listos",
        "EscÃ¡ner QR con linterna y lista rÃ¡pida de entrega en mostrador",
        "Interruptor instantÃ¡neo para marcar productos agotados",
      ],
    },
    admin: {
      tag: "AdministraciÃ³n del Bar",
      tagClass: "tag-emerald",
      title: "Control total de catÃ¡logo, ingresos y operaciÃ³n diaria",
      desc: "Supervisa ventas en efectivo y mensualidad, abre o cierra el bar, edita precios en multimoneda y exporta el reporte diario al instante.",
      image: "/landing/assets/feature-favorites.jpg",
      bullets: [
        "KPIs de facturaciÃ³n, top productos mÃ¡s vendidos y anulaciones",
        "EdiciÃ³n rÃ¡pida de catÃ¡logo, precios e inventario en dÃ³lares",
        "ExportaciÃ³n del reporte diario lista para compartir",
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
      submitBtn.textContent = "Solicitar demostraciÃ³n";
      if (formSuccess) formSuccess.hidden = false;
      pilotForm.reset();
    }, 600);
  });
})();

