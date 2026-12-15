// Mobile menu
const menuButton = document.querySelector('.menu-button');
menuButton?.addEventListener('click', () => {
  const open = document.getElementById('menu').classList.toggle('open');
  menuButton.setAttribute('aria-expanded', open);
});
// Sliders: arrows, plus auto-advance unless the visitor prefers less motion
document.querySelectorAll('.carousel').forEach((box) => {
  const slides = box.querySelectorAll('.slide');
  let i = 0, paused = false;
  const go = (step) => {
    slides[i].classList.remove('active');
    i = (i + step + slides.length) % slides.length;
    slides[i].classList.add('active');
  };
  box.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => go(Number(b.dataset.step))));
  box.addEventListener('mouseenter', () => (paused = true));
  box.addEventListener('mouseleave', () => (paused = false));
  box.addEventListener('focusin', () => (paused = true));
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (slides.length > 1 && !calm && document.body.classList.contains('animate'))
    setInterval(() => paused || go(1), 6000);
});
// Brand preview in the admin dashboard
const brandForm = document.getElementById('brand-form');
if (brandForm) {
  const box = document.querySelector('.brand-preview');
  const value = (n) => brandForm.elements[n].value;
  const draw = () => {
    box.querySelector('.preview-bar').textContent = value('announcement');
    box.querySelector('.preview-bar').style.background = value('announcement_color');
    box.querySelector('.preview-body').style.background = value('navy');
    box.querySelector('.preview-name').textContent = value('name');
    box.querySelector('.preview-tagline').textContent = value('tagline');
    box.querySelector('.preview-button').style.cssText = `background:${value('accent')};color:${value('navy')}`;
  };
  brandForm.addEventListener('input', draw);
  draw();
}
// Practice test clock (the server also checks the time)
const clock = document.querySelector('.timer');
if (clock) {
  const end = Date.now() + Number(clock.dataset.seconds) * 1000;
  const tick = setInterval(() => {
    const left = Math.max(0, Math.round((end - Date.now()) / 1000));
    clock.textContent = `Time left: ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    if (!left) { clearInterval(tick); document.getElementById('quiz').requestSubmit(); }
  }, 500);
}
// Search suggestions
const box = document.querySelector('.search input');
if (box) {
  let wait;
  box.addEventListener('input', () => {
    clearTimeout(wait);
    wait = setTimeout(async () => {
      const titles = await (await fetch('/suggest?q=' + encodeURIComponent(box.value))).json();
      document.getElementById('suggestions').replaceChildren(...titles.map(t => new Option(t)));
    }, 250);
  });
}
document.querySelectorAll('.print').forEach(b => b.addEventListener('click', () => window.print()));
// Desktop: only one dropdown open at a time, and a click elsewhere closes it
const groups = document.querySelectorAll('.group');
document.addEventListener('click', (e) => groups.forEach((g) => { if (matchMedia('(min-width:981px)').matches && !g.contains(e.target)) g.open = false; }));
