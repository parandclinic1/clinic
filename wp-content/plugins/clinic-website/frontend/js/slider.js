document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".cw-slider").forEach(function (slider) {
    const slides = Array.from(slider.querySelectorAll(".cw-slide"));
    const dots = Array.from(slider.querySelectorAll(".cw-slider-dot"));

    if (slides.length <= 1) return;

    let currentIndex = 0;
    let autoplay = null;

    function showSlide(index) {
      currentIndex = (index + slides.length) % slides.length;

      slides.forEach(function (slide, i) {
        const active = i === currentIndex;
        slide.classList.toggle("is-active", active);
        slide.setAttribute("aria-hidden", active ? "false" : "true");
      });

      dots.forEach(function (dot, i) {
        const active = i === currentIndex;
        dot.classList.toggle("is-active", active);
        dot.setAttribute("aria-current", active ? "true" : "false");
      });
    }

    function stopAutoplay() {
      if (autoplay) {
        window.clearInterval(autoplay);
        autoplay = null;
      }
    }

    function startAutoplay() {
      if (autoplay || document.hidden) return;

      autoplay = window.setInterval(function () {
        showSlide(currentIndex + 1);
      }, 5000);
    }

    dots.forEach(function (dot, index) {
      dot.addEventListener("click", function () {
        showSlide(index);
        stopAutoplay();
        startAutoplay();
      });
    });

    document.addEventListener("visibilitychange", function () {
      if (document.hidden) {
        stopAutoplay();
      } else {
        startAutoplay();
      }
    });

    showSlide(0);
    startAutoplay();
  });
});


/* Mouse-driven 3D movement for the homepage glass hero panel */
(function () {
  function initHeroPointerMotion() {
    const hero = document.querySelector(".cw-homepage .cw-hero");
    const panel = hero && hero.querySelector(".cw-hero-content");
    if (!hero || !panel || window.innerWidth <= 768) return;

    const reduceMotion = window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduceMotion) return;

    let frame = 0;
    let pointerInside = false;
    let latestX = 0;
    let latestY = 0;

    function resetPanel() {
      pointerInside = false;
      if (frame) window.cancelAnimationFrame(frame);
      panel.style.removeProperty("transform");
      panel.style.removeProperty("will-change");
    }

    function updatePanel(event) {
      if (event.pointerType === "touch" || window.innerWidth <= 768) return;
      const rect = hero.getBoundingClientRect();
      const inside = event.clientX >= rect.left && event.clientX <= rect.right &&
        event.clientY >= rect.top && event.clientY <= rect.bottom;

      if (!inside) {
        if (pointerInside) resetPanel();
        return;
      }

      pointerInside = true;
      latestX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width) * 2 - 1));
      latestY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height) * 2 - 1));

      if (frame) window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(function () {
        const tiltX = (-latestY * 5).toFixed(2);
        const tiltY = (latestX * 6).toFixed(2);
        const shiftX = (latestX * 12).toFixed(1);
        const shiftY = (latestY * 9).toFixed(1);
        panel.style.willChange = "transform";
        panel.style.transform =
          "perspective(1300px) rotateX(" + tiltX + "deg) rotateY(" + tiltY +
          "deg) translate3d(" + shiftX + "px," + shiftY + "px,42px)";
      });
    }

    hero.addEventListener("pointermove", updatePanel, { passive: true });
    hero.addEventListener("pointerleave", resetPanel, { passive: true });
    window.addEventListener("blur", resetPanel);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initHeroPointerMotion, { once: true });
  } else {
    initHeroPointerMotion();
  }
})();
