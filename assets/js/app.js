document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.alert-success').forEach((el) => {
    setTimeout(() => { el.style.transition = 'opacity 0.4s ease'; el.style.opacity = '0'; }, 4000);
  });
});
