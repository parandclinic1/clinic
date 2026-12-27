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


/* Full-banner pointer parallax: background image and glass panel */
(function () {
  function initHeroPointerMotion() {
    const hero = document.querySelector(".cw-homepage .cw-hero");
    const panel = hero && hero.querySelector(".cw-hero-content");
    const backgroundImage = hero && hero.querySelector(".cw-hero-background img");
    if (!hero || !panel || !backgroundImage || window.innerWidth <= 768) return;

    const reduceMotion = window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduceMotion) return;

    let frame = 0;
    let active = false;
    let pointerX = 0;
    let pointerY = 0;

    function resetMotion() {
      active = false;
      if (frame) window.cancelAnimationFrame(frame);
      panel.style.removeProperty("transform");
      panel.style.removeProperty("will-change");
      backgroundImage.style.removeProperty("transform");
      backgroundImage.style.removeProperty("will-change");
    }

    function handlePointerMove(event) {
      if ((event.pointerType && event.pointerType === "touch") || window.innerWidth <= 768) return;

      const rect = hero.getBoundingClientRect();
      const inside = event.clientX >= rect.left && event.clientX <= rect.right &&
        event.clientY >= rect.top && event.clientY <= rect.bottom;

      if (!inside) {
        if (active) resetMotion();
        return;
      }

      active = true;
      pointerX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width) * 2 - 1));
      pointerY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height) * 2 - 1));

      if (frame) window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(function () {
        const panelTiltX = (-pointerY * 7).toFixed(2);
        const panelTiltY = (pointerX * 8).toFixed(2);
        const panelShiftX = (pointerX * 18).toFixed(1);
        const panelShiftY = (pointerY * 13).toFixed(1);
        const imageShiftX = (-pointerX * 15).toFixed(1);
        const imageShiftY = (-pointerY * 11).toFixed(1);

        panel.style.willChange = "transform";
        panel.style.transform =
          "perspective(1300px) rotateX(" + panelTiltX + "deg) rotateY(" + panelTiltY +
          "deg) translate3d(" + panelShiftX + "px," + panelShiftY + "px,48px)";

        backgroundImage.style.willChange = "transform";
        backgroundImage.style.transform =
          "scale(1.085) translate3d(" + imageShiftX + "px," + imageShiftY + "px,0)";
      });
    }

    // Listen at window level so movement is detected over every layer of the banner.
    window.addEventListener("pointermove", handlePointerMove, { passive: true });
    window.addEventListener("blur", resetMotion);
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) resetMotion();
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initHeroPointerMotion, { once: true });
  } else {
    initHeroPointerMotion();
  }
})();
