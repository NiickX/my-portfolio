const backToTop = document.getElementById("backToTop");

if (backToTop) {
  let lastScrollY = window.scrollY;

  window.addEventListener(
    "scroll",
    () => {
      const currentScrollY = window.scrollY;

      if (currentScrollY > lastScrollY && currentScrollY > 0) {
        backToTop.classList.add("show");
      } else if (currentScrollY < lastScrollY) {
        backToTop.classList.remove("show");
      }

      lastScrollY = currentScrollY;
    },
    { passive: true },
  );

  backToTop.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
}

const sections = document.querySelectorAll(
  "main > header[id], main > section[id]",
);
const navLinks = document.querySelectorAll(".nav-links a");

if (sections.length && navLinks.length && "IntersectionObserver" in window) {
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          navLinks.forEach((link) => {
            link.classList.toggle(
              "active",
              link.getAttribute("href") === "#" + entry.target.id,
            );
          });
        }
      });
    },
    { rootMargin: "-50% 0px -50% 0px" },
  );

  sections.forEach((section) => observer.observe(section));
}

const lightbox = document.getElementById("lightbox");
const lightboxImg = document.getElementById("lightboxImg");
const galleryImages = document.querySelectorAll(".gallery-images img");

if (lightbox && lightboxImg) {
  let lastFocused = null;

  function openLightbox(img) {
    lastFocused = img;
    lightboxImg.src = img.src;
    lightboxImg.alt = img.alt;
    lightbox.classList.add("open");
    lightbox.setAttribute("aria-hidden", "false");
    document.body.classList.add("no-scroll");
    document.getElementById("lightboxClose")?.focus();
  }

  function closeLightbox() {
    if (!lightbox.classList.contains("open")) return;
    lightbox.classList.remove("open");
    lightbox.setAttribute("aria-hidden", "true");
    document.body.classList.remove("no-scroll");
    lastFocused?.focus();
  }

  galleryImages.forEach((img) => {
    img.tabIndex = 0;
    img.setAttribute("role", "button");

    img.addEventListener("click", () => openLightbox(img));
    img.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        openLightbox(img);
      }
    });
  });

  lightbox.addEventListener("click", (e) => {
    if (e.target !== lightboxImg) closeLightbox();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeLightbox();
  });
}

const reducedMotionQuery = window.matchMedia(
  "(prefers-reduced-motion: reduce)",
);
const finePointerQuery = window.matchMedia(
  "(hover: hover) and (pointer: fine)",
);
const depthBackground = document.querySelector(".depth-background");

if (depthBackground && !reducedMotionQuery.matches) {
  let pointerX = 0;
  let pointerY = 0;
  let ticking = false;

  if (!depthBackground.querySelector(".depth-particles")) {
    const particles = document.createElement("div");
    particles.className = "depth-particles";
    depthBackground.prepend(particles);
  }

  const updateDepth = () => {
    const scrollRange =
      document.documentElement.scrollHeight - window.innerHeight;
    const scrollProgress = scrollRange > 0 ? window.scrollY / scrollRange : 0;

    depthBackground.style.setProperty("--pointer-x", `${pointerX}px`);
    depthBackground.style.setProperty("--pointer-y", `${pointerY}px`);
    depthBackground.style.setProperty(
      "--scroll-depth",
      `${scrollProgress * 120}px`,
    );
    ticking = false;
  };

  const requestUpdate = () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(updateDepth);
    }
  };

  if (finePointerQuery.matches) {
    window.addEventListener(
      "pointermove",
      (event) => {
        pointerX = (event.clientX / window.innerWidth - 0.5) * 38;
        pointerY = (event.clientY / window.innerHeight - 0.5) * 30;
        requestUpdate();
      },
      { passive: true },
    );
  }

  window.addEventListener("scroll", requestUpdate, { passive: true });
  window.addEventListener("resize", requestUpdate, { passive: true });
  updateDepth();
}
