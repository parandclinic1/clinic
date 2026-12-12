document.addEventListener("DOMContentLoaded", function () {
  const sliders = document.querySelectorAll(".cw-slider");

  sliders.forEach(function (slider) {
    const slides = Array.from(slider.querySelectorAll(".cw-slide"));
    const prevButton = slider.querySelector(".cw-slider-prev");
    const nextButton = slider.querySelector(".cw-slider-next");
    const dots = Array.from(slider.querySelectorAll(".cw-slider-dot"));

    if (slides.length <= 1) {
      return;
    }

    let currentIndex = 0;
    let autoplay = null;

    const reducedMotion = window.matchMedia(
      "(prefers-reduced-motion: reduce)",
    ).matches;

    function showSlide(index) {
      currentIndex = (index + slides.length) % slides.length;

      slides.forEach(function (slide, i) {
        slide.classList.toggle("is-active", i === currentIndex);
      });

      dots.forEach(function (dot, i) {
        dot.classList.toggle("is-active", i === currentIndex);
        dot.setAttribute("aria-current", i === currentIndex ? "true" : "false");
      });
    }

    function startAutoplay() {
      if (autoplay) {
        return;
      }

      autoplay = setInterval(function () {
        showSlide(currentIndex + 1);
      }, 5000);
    }

    function stopAutoplay() {
      clearInterval(autoplay);
      autoplay = null;
    }

    if (prevButton) {
      prevButton.addEventListener("click", function () {
        showSlide(currentIndex - 1);
      });
    }

    if (nextButton) {
      nextButton.addEventListener("click", function () {
        showSlide(currentIndex + 1);
      });
    }

    dots.forEach(function (dot, index) {
      dot.addEventListener("click", function () {
        showSlide(index);
      });
    });

    const slideArea = slider.querySelector(".cw-slider-track");

    if (slideArea) {
      slideArea.addEventListener("mouseenter", stopAutoplay);
      slideArea.addEventListener("mouseleave", startAutoplay);
    }
    
    slider.addEventListener("focusin", stopAutoplay);
    slider.addEventListener("focusout", function (event) {
      if (!slider.contains(event.relatedTarget)) {
        startAutoplay();
      }
    });

    showSlide(0);
    startAutoplay();
  });
});
