(() => {
  const prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  ).matches;

  /* ---------- Image Protection (Block Right-Click & Drag on Media) ---------- */
  document.addEventListener("contextmenu", (event) => {
    const target = event.target;
    if (
      target instanceof Element &&
      (target.tagName === "IMG" ||
        target.closest(".phone-frame, .bento-media, .role-visual, .portal-stage, .scene2-center-art"))
    ) {
      event.preventDefault();
    }
  });

  document.addEventListener("dragstart", (event) => {
    if (event.target instanceof HTMLImageElement) {
      event.preventDefault();
    }
  });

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

  /* ---------- 3-Phase Portale Cinematic Portal Transition ---------- */
  const portalHero = document.getElementById("portalHero");
  const glassLonchera = document.getElementById("glassLonchera");
  const portalScene2 = document.getElementById("portalScene2");
  const heroEnterBtn = document.getElementById("heroEnterBtn");
  const heroScrollHint = document.getElementById("heroScrollHint");
  const portalBackBtn = document.getElementById("portalBackBtn");

  if (!prefersReducedMotion && portalHero && glassLonchera) {
    let targetTiltX = 0;
    let targetTiltY = 0;
    let currentTiltX = 0;
    let currentTiltY = 0;
    let time = 0;
    let isTransitioning = false;
    let inScene2 = false;
    let touchStartY = 0;
    const timers = [];

    const clearTimers = () => {
      while (timers.length) window.clearTimeout(timers.pop());
    };

    const enterPortal = () => {
      if (isTransitioning || inScene2) return;
      isTransitioning = true;
      clearTimers();
      portalHero.classList.remove("is-reversing");

      // Phase 1: Straighten lunchbox & ignite luminous doorway frame
      portalHero.classList.add("phase-ignite");

      // Phase 2: Doorway fills with light & expands seamlessly to 100vw x 100vh
      timers.push(
        window.setTimeout(() => {
          portalHero.classList.add("phase-expand");
        }, 280)
      );

      // Phase 3: Materialize Scene 2 ("Todo Listo / Antes Del Recreo") with blur-to-sharp
      timers.push(
        window.setTimeout(() => {
          portalHero.classList.add("phase-scene2");
          portalScene2?.setAttribute("aria-hidden", "false");
          inScene2 = true;
        }, 720)
      );

      timers.push(
        window.setTimeout(() => {
          isTransitioning = false;
        }, 1250)
      );
    };

    const exitPortal = () => {
      if (isTransitioning || !inScene2) return;
      isTransitioning = true;
      clearTimers();

      // Mirror Phase 3 -> 2: Cleanly dissolve Scene 2 without forward stagger delays
      portalHero.classList.add("is-reversing");
      portalHero.classList.remove("phase-scene2");
      portalScene2?.setAttribute("aria-hidden", "true");

      // Mirror Phase 2 -> 1: Contract glowing doorway back around lunchbox & reveal lunchbox inside
      timers.push(
        window.setTimeout(() => {
          portalHero.classList.remove("phase-expand");
        }, 220)
      );

      // Mirror Phase 1 -> 0: Softly extinguish doorway glow once fully contracted
      timers.push(
        window.setTimeout(() => {
          portalHero.classList.remove("phase-ignite");
        }, 820)
      );

      // Unlock float & mouse tilt gently after doorway fades out
      timers.push(
        window.setTimeout(() => {
          portalHero.classList.remove("is-reversing");
          inScene2 = false;
          isTransitioning = false;
        }, 1150)
      );
    };

    // Slight downward scroll at top runs the full 3-phase Portale animation automatically;
    // Slight upward scroll at top while in Scene 2 smoothly reverses back to Scene 1!
    window.addEventListener(
      "wheel",
      (event) => {
        if (window.scrollY > 12) return;

        if (isTransitioning) {
          event.preventDefault();
          return;
        }

        if (!inScene2 && event.deltaY > 12) {
          event.preventDefault();
          enterPortal();
        } else if (inScene2 && event.deltaY < -16) {
          event.preventDefault();
          exitPortal();
        }
      },
      { passive: false }
    );

    // Touch swipe support on mobile (cleanly intercepts before native scroll steals gesture)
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
        if (window.scrollY > 16) return;

        if (isTransitioning) {
          event.preventDefault();
          return;
        }

        const currentY = event.touches[0]?.clientY ?? touchStartY;
        const dy = touchStartY - currentY;

        if (!inScene2 && dy > 10) {
          event.preventDefault();
          window.scrollTo({ top: 0, behavior: "instant" });
          enterPortal();
        } else if (inScene2 && dy < -18) {
          event.preventDefault();
          window.scrollTo({ top: 0, behavior: "instant" });
          exitPortal();
        }
      },
      { passive: false }
    );

    heroEnterBtn?.addEventListener("click", enterPortal);
    heroScrollHint?.addEventListener("click", enterPortal);
    portalBackBtn?.addEventListener("click", exitPortal);

    // Subtle 3D tilt parallax on mouse move over hero
    portalHero.addEventListener("pointermove", (event) => {
      if (event.pointerType !== "mouse" || inScene2 || isTransitioning) return;
      const nx = (event.clientX / window.innerWidth - 0.5) * 2;
      const ny = (event.clientY / window.innerHeight - 0.5) * 2;
      targetTiltY = nx * 10;
      targetTiltX = -ny * 7;
    });

    portalHero.addEventListener("pointerleave", () => {
      targetTiltX = 0;
      targetTiltY = 0;
    });

    const tick = () => {
      time += 0.016;
      const locked = isTransitioning || inScene2;
      const goalX = locked ? 0 : targetTiltX;
      const goalY = locked ? 0 : targetTiltY;
      currentTiltX += (goalX - currentTiltX) * 0.1;
      currentTiltY += (goalY - currentTiltY) * 0.1;

      const floatY = locked ? 0 : Math.sin(time * 1.4) * 5.5;
      const baseAngleY = locked ? 0 : -8;
      const rotY = baseAngleY + currentTiltY;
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
      document.getElementById("metricas")?.scrollIntoView({ behavior: "smooth" });
    });
  }

  /* ---------- Scroll Progress Bar & Active Nav Highlight ---------- */
  const scrollProgress = document.getElementById("scrollProgress");
  if (scrollProgress) {
    let ticking = false;
    const updateProgress = () => {
      const maxScroll =
        document.documentElement.scrollHeight - window.innerHeight;
      const ratio = maxScroll > 0 ? Math.min(1, Math.max(0, window.scrollY / maxScroll)) : 0;
      scrollProgress.style.transform = `scaleX(${ratio.toFixed(4)})`;
      ticking = false;
    };
    window.addEventListener(
      "scroll",
      () => {
        if (!ticking) {
          ticking = true;
          window.requestAnimationFrame(updateProgress);
        }
      },
      { passive: true }
    );
    updateProgress();
  }

  const navAnchors = Array.from(document.querySelectorAll(".nav-pill a[href^='#']"));
  if (navAnchors.length && "IntersectionObserver" in window) {
    const sections = navAnchors
      .map((a) => document.querySelector(a.getAttribute("href") || ""))
      .filter(Boolean);

    const navObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const id = `#${entry.target.id}`;
          navAnchors.forEach((a) => {
            a.classList.toggle("is-active", a.getAttribute("href") === id);
          });
        });
      },
      { rootMargin: "-38% 0px -48% 0px", threshold: 0.01 }
    );
    sections.forEach((sec) => navObserver.observe(sec));
  }

  /* ---------- Pointer-Tracking Spotlight Sheen ---------- */
  if (!prefersReducedMotion) {
    document.querySelectorAll(".spotlight-card").forEach((card) => {
      card.addEventListener("pointermove", (event) => {
        if (event.pointerType !== "mouse") return;
        const rect = card.getBoundingClientRect();
        card.style.setProperty("--mx", `${(event.clientX - rect.left).toFixed(1)}px`);
        card.style.setProperty("--my", `${(event.clientY - rect.top).toFixed(1)}px`);
      });
    });
  }

  /* ---------- Interactive 3-Stakeholder Switcher (Familia, Bar, Colegio) ---------- */
  const ROLES = {
    family: {
      tag: "Padres y Estudiantes",
      tagClass: "tag-leaf",
      title: "Alimentación saludable, control diario y retiro sin filas",
      desc: "Los padres recargan la billetera escolar, fijan topes diarios, bloquean alérgenos y pueden dejar la pre-orden lista desde casa. Los estudiantes retiran con su pase QR o carnet impreso sin necesitar celular.",
      image: "/media/showcase-menu.jpg",
      kpis: [
        { value: "$0", label: "App gratuita para familias" },
        { value: "Carnet QR", label: "Funciona sin celular" },
      ],
      bullets: [
        "Menú saludable con combos del día, favoritos y filtros de saldo",
        "Bloqueo de alergias, horarios permitidos y alertas en cada compra",
        "Consentimiento del representante y privacidad de menores (LOPDP)",
      ],
    },
    bar: {
      tag: "Bar Escolar · Caja, Cocina y Gestión",
      tagClass: "tag-emerald",
      title: "Atiende recreos pico en segundos y cuadra caja sin errores",
      desc: "Centraliza pedidos anticipados de la app y ventas en mostrador en una sola terminal. Cobra con billetera prepagada o efectivo con cálculo de vuelto, controla inventario y exporta tu cierre diario.",
      image: "/media/showcase-pos.jpg",
      kpis: [
        { value: "1 escaneo", label: "Entrega y cobro QR" },
        { value: "Caja + App", label: "Un solo cierre diario" },
      ],
      bullets: [
        "Cola de cocina en tiempo real separada por estado de preparación",
        "Terminal POS con billetera estudiantil, efectivo con vuelto y recibos",
        "Gráfico interactivo de ingresos, margen estimado y control de agotados",
      ],
    },
    school: {
      tag: "Colegio · Rectorado y Secretaría",
      tagClass: "tag-honey",
      title: "Gobierno multi-bar, normativa nutricional y liquidación exacta",
      desc: "Supervisa todos los bares del establecimiento, carga cursos completos por CSV con sus tutores, fija los horarios oficiales de recreo y controla cuánto transferir a cada bar por mensualidad.",
      image: "/media/showcase-admin.jpg",
      kpis: [
        { value: "Multi-bar", label: "Liquidación por bar" },
        { value: "CSV", label: "Carga masiva alumnos" },
      ],
      bullets: [
        "Creación de bares y gestión de credenciales con revocación inmediata",
        "Horarios oficiales de recreo, normativa nutricional y comunicados",
        "Reportes institucionales, emisión de carnets QR y pausa global",
      ],
    },
  };

  const rolesSwitcher = document.getElementById("rolesSwitcher");
  const rolesIndicator = document.getElementById("rolesIndicator");
  const rolePanel = document.getElementById("rolePanel");
  const roleTabs = document.querySelectorAll(".role-tab");
  const roleImage = document.getElementById("roleImage");
  const roleTag = document.getElementById("roleTag");
  const roleTitle = document.getElementById("roleTitle");
  const roleDesc = document.getElementById("roleDesc");
  const roleKpis = document.getElementById("roleKpis");
  const roleBullets = document.getElementById("roleBullets");

  const moveRoleIndicator = (activeTab) => {
    if (!rolesSwitcher || !rolesIndicator || !activeTab) return;
    const swRect = rolesSwitcher.getBoundingClientRect();
    const tabRect = activeTab.getBoundingClientRect();
    rolesIndicator.style.width = `${tabRect.width}px`;
    rolesIndicator.style.transform = `translate3d(${tabRect.left - swRect.left - 5}px, 0, 0)`;
  };

  const initialActiveTab = rolesSwitcher?.querySelector(".role-tab.is-active");
  if (initialActiveTab) {
    window.requestAnimationFrame(() => moveRoleIndicator(initialActiveTab));
    window.addEventListener("resize", () => {
      const current = rolesSwitcher?.querySelector(".role-tab.is-active");
      if (current) moveRoleIndicator(current);
    });
  }

  let roleSwitchTimer = null;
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
      moveRoleIndicator(tab);
      if (window.innerWidth <= 760) {
        tab.scrollIntoView({
          behavior: prefersReducedMotion ? "auto" : "smooth",
          inline: "center",
          block: "nearest",
        });
      }

      if (roleSwitchTimer) window.clearTimeout(roleSwitchTimer);
      rolePanel?.classList.add("is-switching");

      roleSwitchTimer = window.setTimeout(() => {
        if (roleTag) {
          roleTag.textContent = data.tag;
          roleTag.className = `bento-tag ${data.tagClass}`;
        }
        if (roleTitle) roleTitle.textContent = data.title;
        if (roleDesc) roleDesc.textContent = data.desc;
        if (roleKpis && data.kpis) {
          roleKpis.innerHTML = data.kpis
            .map(
              (kpi) =>
                `<div class="role-kpi"><strong>${kpi.value}</strong><span>${kpi.label}</span></div>`
            )
            .join("");
        }
        if (roleImage) {
          roleImage.setAttribute("src", data.image);
          roleImage.setAttribute("alt", data.title);
        }
        if (roleBullets) {
          roleBullets.innerHTML = data.bullets
            .map((item) => `<li>${item}</li>`)
            .join("");
        }
        rolePanel?.classList.remove("is-switching");
      }, 150);
    });
  });

  /* ---------- Staggered Scroll Reveal + Animated Count-Up + Steps Rail ---------- */
  const animateCount = (el) => {
    const target = Number(el.getAttribute("data-count-to"));
    if (!Number.isFinite(target)) return;
    const prefix = el.getAttribute("data-prefix") || "";
    const suffix = el.getAttribute("data-suffix") || "";
    const duration = 900;
    const start = performance.now();

    const step = (now) => {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 3);
      const current = Math.round(eased * target);
      el.textContent = `${prefix}${current}${suffix}`;
      if (t < 1) {
        window.requestAnimationFrame(step);
      } else {
        el.textContent = `${prefix}${target}${suffix}`;
      }
    };
    window.requestAnimationFrame(step);
  };

  if (!prefersReducedMotion && "IntersectionObserver" in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          const delay = el.getAttribute("data-delay");
          if (delay) el.style.setProperty("--reveal-delay", `${delay}ms`);
          el.classList.add("is-visible");

          const counter = el.querySelector("[data-count-to]");
          if (counter) animateCount(counter);

          observer.unobserve(el);
        });
      },
      { threshold: 0.14 }
    );
    document.querySelectorAll(".reveal").forEach((el) => observer.observe(el));

    const stepsWrap = document.getElementById("stepsWrap");
    if (stepsWrap) {
      const stepsObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              stepsWrap.classList.add("is-drawn");
              stepsObserver.unobserve(stepsWrap);
            }
          });
        },
        { threshold: 0.25 }
      );
      stepsObserver.observe(stepsWrap);
    }
  } else {
    document
      .querySelectorAll(".reveal")
      .forEach((el) => el.classList.add("is-visible"));
    document.getElementById("stepsWrap")?.classList.add("is-drawn");
  }

  /* ---------- Custom Accessible Role Dropdown ---------- */
  const roleSelect = document.getElementById("roleSelect");
  const roleTrigger = document.getElementById("contactRoleTrigger");
  const roleValueLabel = document.getElementById("contactRoleValue");
  const roleHiddenInput = document.getElementById("contactRole");
  const roleOptions = Array.from(
    roleSelect?.querySelectorAll(".custom-select-option") ?? []
  );

  const roleFieldRow = roleSelect?.closest(".field-row");

  const closeRoleSelect = () => {
    roleSelect?.classList.remove("is-open");
    roleFieldRow?.classList.remove("has-open-select");
    roleTrigger?.setAttribute("aria-expanded", "false");
  };

  const selectRoleOption = (opt) => {
    const val = opt.getAttribute("data-value") || "concesionario";
    const text = opt.querySelector("span")?.textContent || val;
    if (roleHiddenInput instanceof HTMLInputElement) {
      roleHiddenInput.value = val;
    }
    if (roleValueLabel) roleValueLabel.textContent = text;
    roleOptions.forEach((o) => {
      const active = o === opt;
      o.classList.toggle("is-selected", active);
      o.setAttribute("aria-selected", String(active));
    });
    closeRoleSelect();
  };

  if (roleSelect && roleTrigger && roleOptions.length) {
    roleTrigger.addEventListener("click", () => {
      const open = roleSelect.classList.toggle("is-open");
      roleFieldRow?.classList.toggle("has-open-select", open);
      roleTrigger.setAttribute("aria-expanded", String(open));
    });

    roleOptions.forEach((opt) => {
      opt.addEventListener("click", () => selectRoleOption(opt));
      opt.addEventListener("keydown", (event) => {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          selectRoleOption(opt);
          roleTrigger.focus();
        } else if (event.key === "Escape") {
          closeRoleSelect();
          roleTrigger.focus();
        }
      });
    });

    document.addEventListener("click", (event) => {
      if (
        roleSelect.classList.contains("is-open") &&
        event.target instanceof Node &&
        !roleSelect.contains(event.target)
      ) {
        closeRoleSelect();
      }
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && roleSelect.classList.contains("is-open")) {
        closeRoleSelect();
        roleTrigger.focus();
      }
    });
  }

  /* ---------- Demo Request Form (Real API POST /api/demo-requests) ---------- */
  const pilotForm = document.getElementById("pilotForm");
  const formError = document.getElementById("formError");
  const formSuccess = document.getElementById("formSuccess");
  const submitBtn = document.getElementById("submitBtn");

  pilotForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!(pilotForm instanceof HTMLFormElement) || !submitBtn) return;

    const school = pilotForm.schoolName.value.trim();
    const contact = pilotForm.contactName.value.trim();
    const email = pilotForm.contactEmail.value.trim();
    const role = pilotForm.contactRole.value || "concesionario";
    const studentsRaw = pilotForm.studentsCount.value.trim();
    const studentsCount = studentsRaw ? Number(studentsRaw) : null;

    if (!school || !contact || !email) {
      if (formError) {
        formError.textContent =
          "Completa el nombre del colegio, tu nombre y un correo o WhatsApp de contacto.";
        formError.hidden = false;
      }
      if (formSuccess) formSuccess.hidden = true;
      return;
    }

    if (formError) formError.hidden = true;
    if (formSuccess) formSuccess.hidden = true;
    submitBtn.setAttribute("disabled", "true");
    submitBtn.textContent = "Enviando solicitud...";

    try {
      const response = await fetch("/api/demo-requests", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          schoolName: school,
          contactName: contact,
          contactRole: role,
          contactEmail: email,
          studentsCount:
            studentsCount && Number.isFinite(studentsCount)
              ? studentsCount
              : null,
        }),
      });

      const payload = await response.json().catch(() => ({}));

      if (!response.ok) {
        const firstFieldError =
          payload?.errors && typeof payload.errors === "object"
            ? Object.values(payload.errors).flat()[0]
            : null;
        throw new Error(
          firstFieldError ||
            payload?.message ||
            "No pudimos registrar tu solicitud. Intenta nuevamente o escríbenos por WhatsApp."
        );
      }

      if (formSuccess) formSuccess.hidden = false;
      pilotForm.reset();
      if (roleOptions[0]) selectRoleOption(roleOptions[0]);
    } catch (err) {
      if (formError) {
        formError.textContent =
          err instanceof Error
            ? err.message
            : "Error de conexión. Intenta nuevamente o escríbenos por WhatsApp.";
        formError.hidden = false;
      }
    } finally {
      submitBtn.removeAttribute("disabled");
      submitBtn.textContent = "Solicitar demostración";
    }
  });
})();
