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


/* Subtle pointer parallax for the homepage glass hero panel */
document.addEventListener("DOMContentLoaded", function () {
  const hero = document.querySelector(".cw-homepage .cw-hero");
  const panel = hero && hero.querySelector(".cw-hero-content");

  if (!hero || !panel || !window.matchMedia("(hover: hover) and (pointer: fine) and (min-width: 769px)").matches) {
    return;
  }

  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    return;
  }

  let frame = null;

  function resetPanel() {
    panel.classList.remove("cw-hero-pointer-active");
    panel.style.removeProperty("--cw-hero-tilt-x");
    panel.style.removeProperty("--cw-hero-tilt-y");
    panel.style.removeProperty("--cw-hero-shift-x");
    panel.style.removeProperty("--cw-hero-shift-y");
  }

  hero.addEventListener("pointermove", function (event) {
    const rect = hero.getBoundingClientRect();
    const x = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width) * 2 - 1));
    const y = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height) * 2 - 1));

    if (frame) window.cancelAnimationFrame(frame);
    frame = window.requestAnimationFrame(function () {
      panel.classList.add("cw-hero-pointer-active");
      panel.style.setProperty("--cw-hero-tilt-x", (-y * 3.2).toFixed(2) + "deg");
      panel.style.setProperty("--cw-hero-tilt-y", (x * 4.2).toFixed(2) + "deg");
      panel.style.setProperty("--cw-hero-shift-x", (x * 9).toFixed(1) + "px");
      panel.style.setProperty("--cw-hero-shift-y", (y * 7).toFixed(1) + "px");
    });
  }, { passive: true });

  hero.addEventListener("pointerleave", function () {
    if (frame) window.cancelAnimationFrame(frame);
    frame = window.requestAnimationFrame(resetPanel);
  });
});
