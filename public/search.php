<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$index = [
    ['t' => 'Home', 'u' => 'index.php', 'd' => 'Colm Benedict, author of a memoir of Northern Ireland and personal turning points.'],
    ['t' => 'About the Author', 'u' => 'about.php', 'd' => 'Background, curiosity, and perspective of Colm Benedict.'],
    ['t' => 'About the Book', 'u' => 'book.php', 'd' => 'The chapters and themes of the memoir.'],
    ['t' => 'Shop', 'u' => 'shop.php', 'd' => 'Buy the eBook.'],
    ['t' => 'Contact', 'u' => 'contact.php', 'd' => 'Send a message about the book or a general enquiry.'],
];
foreach (shop_data() as $p) $index[] = ['t' => $p['title'] . ' (' . $p['format'] . ')', 'u' => 'shop.php', 'd' => $p['desc']];
layout_start(['title' => 'Search | Colm Benedict', 'desc' => 'Search the Colm Benedict website.', 'active' => '']);
page_banner('FIND', 'Search');
?>
  <section class="page-section paper-white">
    <div class="container" style="max-width:860px">
      <input id="q" class="form-control search-input" type="search" placeholder="Search the site" aria-label="Search the site" autofocus>
      <div id="results"></div>
    </div>
  </section>
  <script>
  const INDEX = <?= json_encode($index, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const q = document.getElementById('q'), out = document.getElementById('results');
  function esc(s) { return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
  function render() {
    const t = q.value.trim().toLowerCase();
    const hits = t ? INDEX.filter(p => (p.t + ' ' + p.d).toLowerCase().includes(t)) : [];
    out.innerHTML = !t ? '<p class="text-center">Type a word to search the site.</p>'
      : hits.length ? hits.map(p => '<div class="result"><a href="' + esc(p.u) + '">' + esc(p.t) + '</a><p>' + esc(p.d) + '</p></div>').join('')
      : '<p class="text-center">No results found. Try another word.</p>';
  }
  q.addEventListener('input', render);
  </script>
<?php layout_end(); ?>
