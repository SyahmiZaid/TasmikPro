document.addEventListener("DOMContentLoaded", function() {
  const inputs = document.querySelectorAll(".input-field");
  const toggle_btn = document.querySelectorAll(".toggle");
  const main = document.querySelector("main");
  const bullets = document.querySelectorAll(".bullets span");
  const images = document.querySelectorAll(".image");
  const textSlider = document.querySelector(".text-group");
  
  let currentIndex = 0;
  const intervalTime = 5000; // 5 seconds between transitions

  // Input field animation
  inputs.forEach((inp) => {
    inp.addEventListener("focus", () => {
      inp.classList.add("active");
    });
    inp.addEventListener("blur", () => {
      if (inp.value != "") return;
      inp.classList.remove("active");
    });
  });

  // Toggle between sign in and sign up forms
  toggle_btn.forEach((btn) => {
    btn.addEventListener("click", () => {
      main.classList.toggle("sign-up-mode");
    });
  });

  // Centralized function to move the slider
  function moveSlider(index) {
    // Update images
    images.forEach((img) => img.classList.remove("show"));
    document.querySelector(`.img-${index}`).classList.add("show");

    // Update text position
    textSlider.style.transform = `translateY(${-(index - 1) * 2.2}rem)`;

    // Update bullets
    bullets.forEach((bull) => bull.classList.remove("active"));
    bullets[index-1].classList.add("active");
    
    // Update current index
    currentIndex = index-1;
  }

  // Set up bullet click events
  bullets.forEach((bullet) => {
    bullet.addEventListener("click", function() {
      const index = this.dataset.value;
      moveSlider(index);
      
      // Reset the interval when manually clicking
      clearInterval(autoRotateInterval);
      autoRotateInterval = setInterval(nextSlide, intervalTime);
    });
  });

  // Function to move to next slide automatically
  function nextSlide() {
    const nextIndex = (currentIndex + 1) % bullets.length;
    moveSlider(parseInt(bullets[nextIndex].dataset.value));
  }

  // Start automatic rotation
  let autoRotateInterval = setInterval(nextSlide, intervalTime);
});