if (typeof window.initLandingJS !== "function") {
  window.initLandingJS = function () {
    document.querySelectorAll('a[href^="#"]').forEach((link) => {
      if (!link.dataset.init) {
        link.dataset.init = "true";
        link.addEventListener("click", (e) => {
          const targetId = link.getAttribute("href");
          if (targetId && targetId !== "#") {
            const target = document.querySelector(targetId);
            if (target) {
              e.preventDefault();
              target.scrollIntoView({
                behavior: "smooth",
                block: "start",
              });
            }
          }
        });
      }
    });
  };

  // ─── SPA-SAFE SCROLL LISTENER ───
  if (!window._lavdinLandingScrollBound) {
    let isTicking = false;
    const toggleSticky = () => {
      if (!isTicking) {
        window.requestAnimationFrame(() => {
          const h = document.getElementById("header"); // Re-fetch in case DOM swapped
          if (h) {
            if (window.scrollY > 50) {
              h.classList.add("sticky");
            } else {
              h.classList.remove("sticky");
            }
          }
          isTicking = false;
        });
        isTicking = true;
      }
    };

    window.addEventListener("scroll", toggleSticky, { passive: true });
    toggleSticky(); // Init on load
    window._lavdinLandingScrollBound = true;
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", window.initLandingJS);
} else {
  window.initLandingJS();
}

window.addEventListener("lavdin:pageLoaded", window.initLandingJS);

// Micro-interactions & animations script
document.addEventListener("DOMContentLoaded", () => {
  // Glow effect for cards
  document.querySelectorAll(".pillar-card").forEach((card) => {
    card.addEventListener("mousemove", (e) => {
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      card.style.setProperty("--mouse-x", `${x}px`);
      card.style.setProperty("--mouse-y", `${y}px`);
    });
  });

  // Scroll reveal observer
  const observerOptions = {
    threshold: 0.1,
    rootMargin: "0px 0px -50px 0px",
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("active");
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  document.querySelectorAll(".reveal").forEach((el) => {
    observer.observe(el);
  });
});
