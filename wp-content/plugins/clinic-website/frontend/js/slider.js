document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".cw-slider").forEach(function (slider) {
    const slides = Array.from(slider.querySelectorAll(".cw-slide"));
    const dots = Array.from(slider.querySelectorAll(".cw-slider-dot"));

    if (!slides.length) return;

    let currentIndex = 0;
    let autoplay = null;
    let isHovered = false;
    let hasFocus = false;

    const reducedMotion = window.matchMedia(
      "(prefers-reduced-motion: reduce)"
    ).matches;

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
      if (
        slides.length <= 1 ||
        reducedMotion ||
        document.hidden ||
        isHovered ||
        hasFocus ||
        autoplay
      ) {
        return;
      }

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

    slider.addEventListener("mouseenter", function () {
      isHovered = true;
      stopAutoplay();
    });

    slider.addEventListener("mouseleave", function () {
      isHovered = false;
      startAutoplay();
    });

    slider.addEventListener("focusin", function () {
      hasFocus = true;
      stopAutoplay();
    });

    slider.addEventListener("focusout", function (event) {
      if (!slider.contains(event.relatedTarget)) {
        hasFocus = false;
        startAutoplay();
      }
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
