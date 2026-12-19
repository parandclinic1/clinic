document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-cw-showcase-slider]").forEach(function (stage) {
    const track = stage.querySelector(".cw-showcase-track");
    const slides = Array.from(stage.querySelectorAll(".cw-showcase-slide"));
    const dots = Array.from(stage.querySelectorAll(".cw-showcase-dot"));

    if (!track || slides.length === 0) return;

    let currentIndex = 0;
    let autoplay = null;

    function positionTrack() {
      const activeSlide = slides[currentIndex];
      if (!activeSlide) return;

      // هر تصویر عمودی دقیقاً پشت قاب ثابت گوشی در مرکز قرار می‌گیرد.
      const slideCenter = activeSlide.offsetLeft + activeSlide.offsetWidth / 2;
      const offset = stage.clientWidth / 2 - slideCenter;
      track.style.transform = "translate3d(" + offset + "px, -50%, 0)";
    }

    function showSlide(index) {
      currentIndex = (index + slides.length) % slides.length;

      slides.forEach(function (slide, i) {
        const active = i === currentIndex;
        slide.classList.toggle("is-active", active);
        slide.setAttribute("aria-pressed", active ? "true" : "false");
      });

      dots.forEach(function (dot, i) {
        const active = i === currentIndex;
        dot.classList.toggle("is-active", active);
        if (active) {
          dot.setAttribute("aria-current", "true");
        } else {
          dot.removeAttribute("aria-current");
        }
      });

      positionTrack();
    }

    function stopAutoplay() {
      if (autoplay) {
        window.clearInterval(autoplay);
        autoplay = null;
      }
    }

    function startAutoplay() {
      if (slides.length < 2 || autoplay || document.hidden) return;
      autoplay = window.setInterval(function () {
        showSlide(currentIndex + 1);
      }, 5000);
    }

    slides.forEach(function (slide, index) {
      slide.addEventListener("click", function () {
        showSlide(index);
        stopAutoplay();
        startAutoplay();
      });
    });

    dots.forEach(function (dot, index) {
      dot.addEventListener("click", function () {
        showSlide(index);
        stopAutoplay();
        startAutoplay();
      });
    });

    window.addEventListener("resize", positionTrack);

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
