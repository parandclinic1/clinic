document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("[data-cw-showcase-slider]").forEach(function (stage) {
    const track = stage.querySelector(".cw-showcase-track");
    const originalSlides = Array.from(track ? track.querySelectorAll(".cw-showcase-slide") : []);
    const previousButton = stage.querySelector("[data-showcase-prev]");
    const nextButton = stage.querySelector("[data-showcase-next]");
    const currentCounter = stage.querySelector(".cw-showcase-pagination-current");
    const totalCounter = stage.querySelector(".cw-showcase-pagination-total");

    if (!track || originalSlides.length === 0) return;

    const total = originalSlides.length;
    let currentIndex = 1;
    let autoplay = null;
    let wheelLocked = false;
    let pointerStartX = 0;
    let pointerStartY = 0;
    let isPointerDown = false;
    let isAnimating = false;
    let transitionFallback = null;

    // دو clone ابتدا و انتها، حرکت loop را بدون پرش ممکن می‌کنند.
    const firstClone = originalSlides[0].cloneNode(true);
    const lastClone = originalSlides[total - 1].cloneNode(true);
    firstClone.classList.add("is-clone");
    lastClone.classList.add("is-clone");
    firstClone.setAttribute("aria-hidden", "true");
    lastClone.setAttribute("aria-hidden", "true");
    track.appendChild(firstClone);
    track.insertBefore(lastClone, originalSlides[0]);

    const slides = Array.from(track.querySelectorAll(".cw-showcase-slide"));
    if (totalCounter) totalCounter.textContent = String(total).padStart(2, "0");

    function positionTrack(animate) {
      const activeSlide = slides[currentIndex];
      if (!activeSlide) return;
      if (animate === false) {
        track.style.transition = "none";
      } else {
        track.style.transition = "";
      }
      const center = activeSlide.offsetLeft + activeSlide.offsetWidth / 2;
      const offset = stage.clientWidth / 2 - center;
      track.style.transform = "translate3d(" + offset + "px, -50%, 0)";
    }

    function updateActiveState() {
      slides.forEach(function (slide, index) {
        const active = index === currentIndex;
        slide.classList.toggle("is-active", active);
        slide.setAttribute("aria-current", active ? "true" : "false");
        if (slide.classList.contains("is-clone")) {
          slide.setAttribute("tabindex", "-1");
        }
      });

      const realIndex = (currentIndex - 1 + total) % total;
      if (currentCounter) currentCounter.textContent = String(realIndex + 1).padStart(2, "0");
    }

    function finishTransition() {
      if (transitionFallback) {
        window.clearTimeout(transitionFallback);
        transitionFallback = null;
      }

      if (currentIndex === 0) {
        currentIndex = total;
        positionTrack(false);
      } else if (currentIndex === total + 1) {
        currentIndex = 1;
        positionTrack(false);
      }

      updateActiveState();
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
          track.style.transition = "";
          isAnimating = false;
        });
      });
    }

    function goTo(index) {
      if (isAnimating) return;
      currentIndex = index;
      isAnimating = true;
      updateActiveState();
      positionTrack(true);
      // fallback برای مرورگرهایی که transitionend را ارسال نمی‌کنند.
      transitionFallback = window.setTimeout(finishTransition, 1050);
    }

    function next() {
      goTo(currentIndex + 1);
    }

    function previous() {
      goTo(currentIndex - 1);
    }

    track.addEventListener("transitionend", function (event) {
      if (event.target !== track || event.propertyName !== "transform") return;

      finishTransition();
    });

    function stopAutoplay() {
      if (autoplay) {
        window.clearInterval(autoplay);
        autoplay = null;
      }
    }

    function startAutoplay() {
      if (total < 2 || autoplay || document.hidden ||
          window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
      autoplay = window.setInterval(next, 5000);
    }

    function restartAutoplay() {
      stopAutoplay();
      startAutoplay();
    }

    slides.forEach(function (slide, index) {
      slide.addEventListener("click", function () {
        if (index === currentIndex || isAnimating) return;
        goTo(index);
        restartAutoplay();
      });
    });

    if (nextButton) nextButton.addEventListener("click", function () {
      next();
      restartAutoplay();
    });
    if (previousButton) previousButton.addEventListener("click", function () {
      previous();
      restartAutoplay();
    });

    stage.addEventListener("keydown", function (event) {
      if (event.key === "ArrowRight") {
        event.preventDefault();
        next();
        restartAutoplay();
      } else if (event.key === "ArrowLeft") {
        event.preventDefault();
        previous();
        restartAutoplay();
      }
    });

    // کنترل با چرخ ماوس، فقط وقتی نشانگر روی خود اسلایدر است.
    stage.addEventListener("wheel", function (event) {
      if (wheelLocked || Math.abs(event.deltaY) < 12 && Math.abs(event.deltaX) < 12) return;
      event.preventDefault();
      wheelLocked = true;
      if (event.deltaY > 0 || event.deltaX > 0) next();
      else previous();
      restartAutoplay();
      window.setTimeout(function () { wheelLocked = false; }, 850);
    }, { passive: false });

    stage.addEventListener("pointerdown", function (event) {
      if (event.target.closest(".cw-showcase-arrow")) return;
      isPointerDown = true;
      pointerStartX = event.clientX;
      pointerStartY = event.clientY;
    });

    stage.addEventListener("pointerup", function (event) {
      if (!isPointerDown) return;
      isPointerDown = false;
      const dx = event.clientX - pointerStartX;
      const dy = event.clientY - pointerStartY;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.15) {
        // جهت حرکت انگشت در نمایش LTR اسلایدر
        if (dx < 0) next();
        else previous();
        restartAutoplay();
      }
    });

    stage.addEventListener("pointercancel", function () {
      isPointerDown = false;
    });

    window.addEventListener("resize", function () {
      positionTrack(false);
      requestAnimationFrame(function () { track.style.transition = ""; });
    });

    document.addEventListener("visibilitychange", function () {
      if (document.hidden) stopAutoplay();
      else startAutoplay();
    });

    updateActiveState();
    positionTrack(false);
    requestAnimationFrame(function () {
      track.style.transition = "";
      startAutoplay();
    });
  });
});
