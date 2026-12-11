const nav = document.querySelector('.site-nav');
const toTop = document.getElementById('toTop');

// Navbar shadow + back-to-top button
function onScroll() {
  nav.classList.toggle('scrolled', window.scrollY > 20);
  toTop.classList.toggle('show', window.scrollY > 600);
}
window.addEventListener('scroll', onScroll, { passive: true });
onScroll();
toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

// Close the mobile menu after a click
const menu = document.getElementById('menu');
menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
  if (menu.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(menu).hide();
}));

// Fade-in on scroll
const io = new IntersectionObserver(entries => entries.forEach(e => {
  if (e.isIntersecting) { e.target.classList.add('show'); io.unobserve(e.target); }
}), { threshold: 0.12 });
document.querySelectorAll('.reveal').forEach(el => io.observe(el));

// Excerpt open / close icon
const excerpt = document.getElementById('excerptBody');
if (excerpt) {
  const icon = document.querySelector('.excerpt-head i');
  excerpt.addEventListener('hide.bs.collapse', () => icon.className = 'bi bi-plus');
  excerpt.addEventListener('show.bs.collapse', () => icon.className = 'bi bi-dash');
}

// Book trailer: paste the YouTube embed link, e.g. https://www.youtube.com/embed/VIDEO_ID
const TRAILER_URL = '';
if (TRAILER_URL && document.getElementById('trailerFrame')) {
  document.getElementById('trailerFrame').innerHTML =
    `<iframe src="${TRAILER_URL}" title="Life as a Self Employed Spy book trailer" allowfullscreen loading="lazy"></iframe>`;
}
