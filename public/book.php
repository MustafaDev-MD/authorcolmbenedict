<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
layout_start(['title' => 'About A Children’s War by Colm Benedict Book Overview', 'desc' => 'Explore all 14 chapters of Life as a Self Employed Spy: A Children\'s War by Colm Benedict, covering childhood, Bloody Sunday, forgiveness, peace history, and future vision.', 'active' => 'book.php']);
?>
  <!-- PAGE BANNER -->
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">ABOUT THE BOOK</p>
      <h1>Life as a Self Employed Spy: A Children’s War</h1>
    </div>
  </header>

  <section class="page-section paper-white">
    <div class="container">
      <div class="row g-5 align-items-center">
        <div class="col-lg-5 reveal"><div class="book-frame"><div class="book-inner"><img src="assets/images/book-mockup.jpg" alt="Book cover: Life as a Self Employed Spy"></div></div></div>
        <div class="col-lg-7 reveal">
          <p class="lead-text"><em>Life as a Self Employed Spy: A Children’s War</em> spans fourteen chapters of personal memory, candid reflection, and big picture ideas.</p>
          <p>It moves from early childhood in Northern Ireland through major personal turning points, music and creative recollections, and later chapters on science, recovery, and looking ahead.</p>
          <div class="tags mb-3"><span>Memoir</span><span>14 Chapters</span><span>Northern Ireland</span></div>
          <a class="btn btn-book" href="shop.php">Order Now <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </section>

  <section class="page-section paper-beige">
    <div class="container">
      <h2 class="title text-center mb-5 reveal">What’s Inside the Book</h2>
      <div class="row g-4 justify-content-center">
        <div class="col-md-6 col-lg-4 reveal"><article class="feature h-100"><i class="bi bi-book"></i><div><h3>Early Childhood and Northern Ireland</h3><p>Growing up amid conflict, school struggles, everyday moments, and watching Bloody Sunday unfold.</p></div></article></div>
        <div class="col-md-6 col-lg-4 reveal"><article class="feature h-100"><i class="bi bi-signpost-split"></i><div><h3>Turning Points and Politics</h3><p>Personal accounts involving a soldier and forgiveness, along with recollections connected to Tony Blair and the Good Friday Agreement.</p></div></article></div>
        <div class="col-md-6 col-lg-4 reveal"><article class="feature h-100"><i class="bi bi-music-note-beamed"></i><div><h3>Music, Travel and Life on the Move</h3><p>Stories from different chapters of life, including meeting the Scorpions, thoughts around Rihanna and ‘Umbrella,’ and time spent abroad.</p></div></article></div>
        <div class="col-md-6 col-lg-4 reveal"><article class="feature h-100"><i class="bi bi-heart-pulse"></i><div><h3>Physics, Hardship and Recovery</h3><p>Ideas around time, space, and research, alongside open chapters on grief, hospital recovery, and mental health.</p></div></article></div>
        <div class="col-md-6 col-lg-4 reveal"><article class="feature h-100"><i class="bi bi-globe2"></i><div><h3>Looking Ahead</h3><p>Reflections on peace, future collaboration, and the vision of working toward a Type One Civilization.</p></div></article></div>
      </div>
    </div>
  </section>

  <section class="page-section paper-white">
    <div class="container text-center">
      <div class="photo-single reveal"><img class="photo" src="assets/images/colm-benedict-evening.jpg" width="1200" height="1600" alt="Colm Benedict with a companion at an evening gathering"></div>
      <p class="closing reveal">The <a href="./#trailer">book trailer on the home page</a> offers a quick visual sense of the tone and central hook before you read further.</p>
      <p class="note mx-auto" style="max-width:720px">Note: This book is a personal memoir reflecting the author’s memories, experiences, and interpretations rather than an official historical record. Some parts of the story may feel intense or difficult for some readers.</p>
    </div>
  </section>
<?php layout_end(); ?>
