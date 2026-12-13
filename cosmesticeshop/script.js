



document.addEventListener('DOMContentLoaded', () => {
  const slides = document.querySelectorAll('.slide');
  const leftArrow = document.querySelector('.arrow.left');
  const rightArrow = document.querySelector('.arrow.right');

  if (slides.length === 0) {
    console.log('No slides found - check .slide class');
    return;
  }

  let current = 0;

  const showSlide = (index) => {
    slides.forEach((slide, i) => {
      slide.style.opacity = i === index ? '1' : '0';
    });
  };

  // Auto cycle
  let interval = setInterval(() => {
    current = (current + 1) % slides.length;
    showSlide(current);
  }, 3000);

  // Arrows
  rightArrow?.addEventListener('click', () => {
    clearInterval(interval);
    current = (current + 1) % slides.length;
    showSlide(current);
    interval = setInterval(() => {
      current = (current + 1) % slides.length;
      showSlide(current);
    }, 3000);
  });

  leftArrow?.addEventListener('click', () => {
    clearInterval(interval);
    current = (current - 1 + slides.length) % slides.length;
    showSlide(current);
    interval = setInterval(() => {
      current = (current + 1) % slides.length;
      showSlide(current);
    }, 3000);
  });

  // Start
  showSlide(0);
});



  // Password toggle
  document.querySelectorAll('.toggle-pw').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentNode.querySelector('input');
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.innerHTML = input.type === 'password' ? '<use href="#eye"></use>' : '<use href="#eye-off"></use>';
    });
  });
