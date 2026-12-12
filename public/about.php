<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'About Colm Benedict Author and Memoirist', 'desc' => 'Meet Colm Benedict, author of Life as a Self Employed Spy: A Children\'s War, sharing his Northern Ireland background, physics curiosity, and personal journey.', 'active' => 'about.php']);
?>
  <!-- PAGE BANNER -->
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">ABOUT THE AUTHOR</p>
      <h1>About Colm Benedict</h1>
    </div>
  </header>

  <section class="page-section paper-white">
    <div class="container">
      <div class="row g-5 align-items-center">
        <div class="col-lg-5 reveal"><img class="photo" src="assets/images/colm-benedict-library.jpg" width="1752" height="2336" alt="Colm Benedict seated at a desk in a library"></div>
        <div class="col-lg-7 reveal">
          <p>For as long as I can remember, I have been drawn to questions that do not come with easy answers, including how things work, why people react the way they do, and what sits beneath everyday reality. Growing up in Northern Ireland, curiosity showed up early in my life, even when school, spelling, and ordinary routines felt like an uphill battle.</p>
          <p class="mb-0">Looking back honestly, I recognize that I navigated undiagnosed dyslexia and, at certain points in my life, heavy stretches of grief, stress, and mental health challenges. Writing about those periods is not about pretending everything was simple; it is about being real about what it took to keep going, stay clean, and keep learning.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="page-section paper-beige">
    <div class="container">
      <div class="row g-5 align-items-center flex-lg-row-reverse">
        <div class="col-lg-5 reveal"><img class="photo" src="assets/images/colm-benedict-books.jpg" width="1200" height="1600" alt="Colm Benedict surrounded by books and art volumes"></div>
        <div class="col-lg-7 reveal">
          <h2 class="title mb-4">Books, Art and Curiosity</h2>
          <p class="mb-0">Alongside the harder stretches, my life has included humor, music, travel, friendships, and a lasting fascination with physics and science, from early reflections on space, time, and gravity to later ideas around theoretical metaphysics, satellite data, and defensive concepts. I have also written candidly about experiences and beliefs that many people will find unconventional, sharing them as my own personal perspective rather than an official historical record.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="trailer" id="author-video" aria-labelledby="author-video-title">
    <div class="container">
      <h2 class="title text-center mb-4 reveal" id="author-video-title">Personal Recollections</h2>
      <div class="trailer-box reveal">
        <div class="trailer-video">
          <video controls playsinline preload="none" poster="assets/images/trailer-thumbnail.jpg" onended="this.load()" aria-label="Personal recollections clip: Northern Ireland and political turning points">
            <source src="assets/video/tony-blair-clip.mp4" type="video/mp4">
            Your browser cannot play this video.
          </video>
        </div>
        <p class="note text-center mt-3 mb-0">This short video sequence reflects personal recollections and dramatized scenes tied to Northern Ireland, political turning points, and the themes explored in <em>Life as a Self Employed Spy: A Children's War</em>. It is shared as part of Colm Benedict's personal perspective rather than an official historical record.</p>
      </div>
    </div>
  </section>

  <section class="page-section paper-white">
    <div class="container">
      <div class="photo-pair reveal">
        <figure style="flex:.75"><img class="photo" src="assets/images/colm-benedict-stairs.jpg" width="919" height="1600" alt="Colm Benedict leaning on a white staircase banister in front of red curtains"></figure>
        <figure style="flex:1"><img class="photo" src="assets/images/colm-benedict-cafe-full.jpg" width="1179" height="1181" alt="Colm Benedict seated outdoors at a cafe table"></figure>
      </div>
      <p class="closing reveal">Putting this memoir together has been my way of gathering what I have experienced, reflecting on where I have been, and sharing where my thoughts and future work are headed.</p>
      <div class="text-center"><a class="btn btn-navy" href="book.php">Explore the Book</a></div>
    </div>
  </section>
<?php layout_end(); ?>
