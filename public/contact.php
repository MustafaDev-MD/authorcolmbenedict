<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
require __DIR__ . '/../app/contact.php';
$contact = handle_contact_form('contact.php');
layout_start(['title' => 'Contact Colm Benedict Author Inquiries', 'desc' => 'Reach out to Colm Benedict for questions about Life as a Self Employed Spy: A Children\'s War, book updates, and general inquiries.', 'active' => 'contact.php']);
?>
  <!-- PAGE BANNER -->
  <header class="page-banner">
    <img class="deco banner-bird" src="assets/textures/bird.svg" alt="">
    <img class="deco banner-leaves" src="assets/textures/leaves.svg" alt="">
    <img class="deco banner-feather" src="assets/textures/feather-large.svg" alt="">
    <div class="container text-center">
      <p class="eyebrow-blue">GET IN TOUCH</p>
      <h1>Contact</h1>
    </div>
  </header>

  <!-- CONTACT -->
  <section class="contact" id="contact">
    <div class="container">
      <div class="contact-card d-lg-flex reveal">
        <div class="contact-left mb-5 mb-lg-0">
          <h2>GET IN TOUCH</h2>
          <p class="mb-4">Have a question about the book, a note to share, or a general inquiry? Send a message using the form.</p>
          <p class="note">General messages sent through this form are for book and author inquiries. If you are reaching out regarding publishing or website coordination, please include clear details so your message can be routed properly.</p>
          <h3 class="social-title mt-4 mb-2">MAILING ADDRESS</h3>
          <address class="mb-0">
            71 Gambier House<br>
            Mora Street<br>
            London EC1V 8EJ<br>
            England<br>
            United Kingdom
          </address>
          <hr class="my-4">
          <h3 class="social-title">FOLLOW COLM</h3>
          <div class="d-flex gap-2"><?= render_social_links() ?></div>
        </div>
        <div class="contact-right">
          <h3>SEND A MESSAGE</h3>
          <p class="mb-4">I’d love to hear from you.</p>
          <?php render_contact_form($contact); ?>
        </div>
      </div>
    </div>
  </section>
<?php layout_end(); ?>
