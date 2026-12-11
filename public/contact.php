<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Your session expired. Please try again.', 'err'); }
    elseif (trim((string) ($_POST['website'] ?? '')) !== '') { flash('Thank you. Your message has been sent.'); }
    else {
        $name = trim((string) ($_POST['name'] ?? '')); $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? '')); $message = trim((string) ($_POST['message'] ?? ''));
        if ($name === '' || $message === '' || $subject === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('Please check your name, email, subject and message.', 'err');
        } else {
            db()->prepare('INSERT INTO messages (name,email,subject,message,created_at) VALUES (?,?,?,?,?)')->execute([$name,$email,$subject,$message,now()]);
            notify('New website message: ' . $subject, "From: $name <$email>\n\n$message");
            flash('Thank you. Your message has been sent.');
            redirect('contact.php');
        }
    }
}
$flash = flash();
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
          <hr class="my-4">
          <h3 class="social-title">SOCIAL US</h3>
          <div class="d-flex gap-2"><a class="circle" href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a><a class="circle" href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a><a class="circle" href="#" aria-label="Goodreads"><i class="bi bi-book"></i></a><a class="circle" href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a></div>
        </div>
        <div class="contact-right">
          <h3>SEND A MESSAGE</h3>
          <p class="mb-4">I’d love to hear from you.</p>
          <form id="contactForm" method="post" action="contact.php" novalidate>
            <?= csrf_field() ?>
            <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input class="form-control" name="name" type="text" placeholder="Name" aria-label="Name" required>
            <input class="form-control" name="email" type="email" placeholder="Email Address" aria-label="Email Address" required>
            <input class="form-control" name="subject" type="text" placeholder="Subject" aria-label="Subject" required>
            <textarea class="form-control" name="message" placeholder="Message" aria-label="Message" required></textarea>
            <button class="btn btn-send" type="submit">Send Message <i class="bi bi-arrow-right ms-1"></i></button>
            <?php if ($flash): ?><p class="small mt-2 mb-0 <?= $flash['type'] === 'ok' ? 'text-success' : 'text-danger' ?>" role="status"><?= h($flash['msg']) ?></p><?php endif; ?>
          </form>
        </div>
      </div>
    </div>
  </section>
<?php layout_end(); ?>
