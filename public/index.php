<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
require __DIR__ . '/../app/contact.php';
$contact = handle_contact_form('./');

// EIN Presswire embeds the public homepage in its release previews and articles.
// All other pages and form submissions keep bootstrap's SAMEORIGIN restriction.
if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header_remove('X-Frame-Options');
    header("Content-Security-Policy: frame-ancestors 'self' https://www.einpresswire.com https://einpresswire.com");
}

$amazonHardcoverUrl = 'https://www.amazon.com/dp/B0HVRH44MD';
$amazonPaperbackUrl = 'https://www.amazon.com/dp/B0HVTQDSF4';
layout_start(['title' => 'Colm Benedict Official Author Site', 'desc' => 'Watch the book trailer and explore Life as a Self Employed Spy: A Children\'s War by Colm Benedict, a candid memoir of Northern Ireland and personal turning points.', 'active' => 'index.php']);
?>
  <!-- HERO -->
  <header class="hero" id="home">
    <img class="deco deco-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco deco-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco deco-feather" src="assets/textures/feather-large.svg" alt="">
    <img class="deco deco-feather-sm" src="assets/textures/feather-small.svg" alt="">
    <img class="deco deco-book" src="assets/textures/open-book.svg" alt="">
    <div class="container">
      <div class="hero-copy">
        <p class="eyebrow-blue">AUTHOR OF A CHILDREN’S WAR</p>
        <h1>COLM<br>BENEDICT</h1>
        <p class="tagline">Capturing Stories, Inspiring Minds.</p>
        <p class="hero-text">Some stories follow a neat, predictable road. Mine has always moved through sharp turns as I grew up in Northern Ireland during years of deep division, asked big questions about reality, time, and existence from an early age, and lived through moments that surprised even me.</p>
        <a class="btn btn-navy me-2 mb-2" href="#book">Explore the Book <span class="dot"></span></a>
        <a class="btn btn-ghost mb-2" href="#trailer">Watch the Trailer</a>
      </div>
    </div>
    <div class="hero-photo" role="img" aria-label="Colm Benedict portrait on the home page"></div>
  </header>

  <!-- FEATURED BOOK -->
  <section class="book-section" id="book">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <p class="eyebrow green">FEATURED RELEASE</p>
        <h2 class="title">LIFE AS A SELF EMPLOYED SPY</h2>
        <p class="subtitle">A Children’s War</p>
        <p class="mb-0">By Colm Benedict</p>
      </div>
      <div class="row gx-lg-5 gy-5 align-items-center pt-2">
        <div class="col-lg-6 reveal">
          <div class="book-frame"><div class="book-inner"><img src="assets/images/book-mockup.jpg" width="496" height="659" alt="Life as a Self Employed Spy: A Children's War, book cover on a wooden table"></div></div>
        </div>
        <div class="col-lg-6 reveal ps-lg-5">
          <p class="book-copy">In <em>Life as a Self Employed Spy: A Children's War</em>, I write openly about what I lived through, what I believed was happening around me, and how those experiences shaped the way I see the world today. From early memories of watching Bloody Sunday on television and choosing forgiveness, to my recollections involving Tony Blair and the Good Friday Agreement, stories tied to music and ‘Umbrella,’ and my thoughts on physics, research, and building toward a Type One Civilization, this book is my first person story told without glossing over the difficult parts.</p>
          <p class="book-copy">You do not have to come to these pages expecting a polished Hollywood script or a standard textbook. It is my own account, honest about struggles, loss, mental health, and survival, and driven by the questions that have kept me searching.</p>
          <div class="excerpt" id="chapters">
            <button class="excerpt-head" type="button" data-bs-toggle="collapse" data-bs-target="#excerptBody" aria-expanded="false" aria-controls="excerptBody">What’s Inside the Book <i class="bi bi-plus-lg"></i></button>
            <div class="collapse" id="excerptBody">
              <ul class="covers">
                <li><b>Early Childhood and Northern Ireland:</b> Growing up amid conflict, school struggles, everyday moments, and watching Bloody Sunday unfold.</li>
                <li><b>Turning Points and Politics:</b> Personal accounts involving a soldier and forgiveness, along with recollections connected to Tony Blair and the Good Friday Agreement.</li>
                <li><b>Music, Travel and Life on the Move:</b> Stories from different chapters of life, including meeting the Scorpions, thoughts around Rihanna and ‘Umbrella,’ and time spent abroad.</li>
                <li><b>Physics, Hardship and Recovery:</b> Ideas around time, space, and research, alongside open chapters on grief, hospital recovery, and mental health.</li>
                <li><b>Looking Ahead:</b> Reflections on peace, future collaboration, and the vision of working toward a Type One Civilization.</li>
              </ul>
              <p class="note">This book is a personal memoir reflecting the author’s memories, experiences, and interpretations rather than an official historical record. Some parts of the story may feel intense or difficult for some readers.</p>
            </div>
          </div>
          <div class="tags mt-4"><span>Memoir</span><span>14 Chapters</span><span>Northern Ireland</span></div>
          <div class="order-row flex-wrap">
            <a class="btn btn-book" href="shop.php">Order Now <i class="bi bi-arrow-right ms-1"></i></a>
            <a class="btn btn-outline-blue" href="<?= h($amazonHardcoverUrl) ?>" target="_blank" rel="nofollow noopener"><i class="bi bi-amazon me-1" aria-hidden="true"></i> Hardcover on Amazon</a>
            <a class="btn btn-outline-blue" href="<?= h($amazonPaperbackUrl) ?>" target="_blank" rel="nofollow noopener"><i class="bi bi-amazon me-1" aria-hidden="true"></i> Paperback on Amazon</a>
          </div>
        </div>
      </div>
    </div>
    <div class="container">
    <div class="store-band">
      <div class="store-slider" aria-label="Where to buy the book">
    <div class="store-track">
      <div class="store-group">
        <a class="store" href="<?= h($amazonHardcoverUrl) ?>" target="_blank" rel="nofollow noopener" aria-label="Buy the hardcover on Amazon"><i class="bi bi-amazon" aria-hidden="true"></i> amazon</a>
        <a class="store" href="#">Barnes &amp; Noble</a>
        <a class="store" href="#">audible</a>
        <a class="store" href="#"><i class="bi bi-apple"></i> Apple Books</a>
      </div>
      <div class="store-group" aria-hidden="true">
        <a class="store" href="<?= h($amazonHardcoverUrl) ?>" target="_blank" rel="nofollow noopener" tabindex="-1"><i class="bi bi-amazon" aria-hidden="true"></i> amazon</a>
        <a class="store" href="#">Barnes &amp; Noble</a>
        <a class="store" href="#">audible</a>
        <a class="store" href="#"><i class="bi bi-apple"></i> Apple Books</a>
      </div>
    </div>
  </div>
    </div>
    </div>
</section>

  <!-- BOOK TRAILER -->
  <section class="trailer" id="trailer">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <p class="eyebrow">WATCH</p>
        <h2 class="title">Book Trailer</h2>
      </div>
      <div class="trailer-box reveal">
        <div class="ratio ratio-16x9 bg-black">
          <video controls playsinline preload="none" poster="assets/images/book-trailer-cover.jpg" onended="this.load()" aria-label="Official book trailer for Life as a Self Employed Spy: A Children’s War">
            <source src="assets/video/book-trailer.mp4" type="video/mp4">
            Your browser cannot play this video.
          </video>
        </div>
      </div>
    </div>
  </section>

  <!-- EXPLORE -->
  <section class="craft" id="explore">
    <div class="container">
      <div class="text-center mb-5 reveal">
        <p class="eyebrow">BEHIND THE INK</p>
        <h2 class="title">Explore Further</h2>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-4 reveal"><div class="tile tile-photo" role="img" aria-label="Fountain pen on a handwritten journal"><img class="tile-leaf" src="assets/images/icon-white.png" alt=""></div></div>
        <div class="col-md-6 col-lg-4 reveal">
          <div class="tile tile-quote">
            <i class="bi bi-quote"></i>
            <blockquote>“This book is my first person story told without glossing over the difficult parts.”</blockquote>
            <cite>Colm Benedict</cite>
            <img class="tile-leaf-quote" src="assets/images/icon-white.png" alt="">
          </div>
        </div>
        <div class="col-lg-4 reveal">
          <div class="d-flex flex-column gap-4 h-100">
            <a class="feature" href="book.php"><i class="bi bi-book"></i><div><h3>Explore the Book</h3><p>See what is covered across the 14 chapters and the themes that connect them.</p></div></a>
            <a class="feature" href="about.php"><i class="bi bi-person"></i><div><h3>About the Author</h3><p>Read more about my background, curiosity, and perspective behind the book.</p></div></a>
            <a class="feature" href="contact.php"><i class="bi bi-envelope"></i><div><h3>Contact</h3><p>Reach out directly for book inquiries, updates, or messages.</p></div></a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- AUTHOR -->
  <section class="author" id="author">
    <div class="container">
      <div class="author-wrap reveal">
        <div class="author-media"><img src="assets/images/colm-benedict-cafe-full.jpg" alt="Colm Benedict seated outdoors at a cafe table" loading="lazy"></div>
        <div class="author-card">
          <h2>MEET THE AUTHOR</h2>
          <p>For as long as I can remember, I have been drawn to questions that do not come with easy answers, including how things work, why people react the way they do, and what sits beneath everyday reality. Growing up in Northern Ireland, curiosity showed up early in my life, even when school, spelling, and ordinary routines felt like an uphill battle.</p>
          <div class="signature">Colm Benedict</div>
          <a class="btn btn-outline-box" href="about.php">Full Biography <i class="bi bi-arrow-right ms-1"></i></a>
          <p class="mt-4 mb-0">I also share my research and music on <a class="fw-semibold" href="https://white-house-rap.com/">White House Rap <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- CONTACT -->
  <section class="contact" id="contact">
    <div class="container">
      <div class="contact-card d-lg-flex reveal">
        <div class="contact-left mb-5 mb-lg-0">
          <h2>CONTACT</h2>
          <p class="mb-4">Have a question about the book, a note to share, or a general inquiry? Send a message using the form.</p>
          <p class="note">General messages sent through this form are for book and author inquiries. If you are reaching out regarding publishing or website coordination, please include clear details so your message can be routed properly.</p>
          <hr class="my-4">
          <h3 class="social-title">SOCIAL US</h3>
          <div class="d-flex gap-2"><a class="circle" href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a><a class="circle" href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a><a class="circle" href="#" aria-label="Goodreads"><i class="bi bi-book"></i></a><a class="circle" href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a></div>
        </div>
        <div class="contact-right">
          <h3>SEND A MESSAGE</h3>
          <p class="mb-4">I’d love to hear from you.</p>
          <?php render_contact_form($contact); ?>
          <a id="openContact" class="btn btn-send" href="contact.php#contactForm" target="_blank" rel="noopener" hidden>Open contact form <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i></a>
        </div>
      </div>
    </div>
  </section>
  <script>
    if (window.self !== window.top) {
      // Keep session-based forms and protected destinations outside the embed.
      document.getElementById('contactForm').hidden = true;
      document.getElementById('openContact').hidden = false;
      document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('a[href]:not([href^="#"])').forEach(link => {
          link.target = '_blank';
          link.relList.add('noopener');
        });
      });
    }
  </script>
<?php layout_end(); ?>
