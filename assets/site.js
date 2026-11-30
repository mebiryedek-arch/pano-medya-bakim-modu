
    const yearNode = document.getElementById('pano-medya-year');
    if (yearNode) yearNode.textContent = new Date().getFullYear();
    const revealItems = document.querySelectorAll('.pano-medya-site .reveal');
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      }, {threshold: 0.12});
      revealItems.forEach(item => observer.observe(item));
    } else {
      revealItems.forEach(item => item.classList.add('visible'));
    }
  