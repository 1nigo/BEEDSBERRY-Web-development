<?php
require __DIR__ . '/config.php';
$activePage = 'contact';


$success = null;
if (!empty($_SESSION['flash_contact'])) {
    $success = $_SESSION['flash_contact'];
    unset($_SESSION['flash_contact']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beedsberry | Contact</title>
  <link rel="stylesheet" href="style.css?v=20261206-admin-shell">
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

  <div class="contact-form-section">
    <div class="contact-form-card">
      <h2>Let's Talk Charms.ᐟ</h2>
      <p class="form-sub">Got a question, a custom idea, or a bulk order? Fill this out and we'll get back to you 🍓</p>

      <?php if (!$success): ?>
      <?php if (($_GET['error'] ?? '') === 'invalid'): ?>
        <p class="form-error-message" role="alert">Please fill in every field with a valid value and try again.</p>
      <?php endif; ?>
      <?php if (($_GET['error'] ?? '') === 'toolong'): ?>
        <p class="form-error-message" role="alert">One of your entries is too long. Names up to 100 characters, email up to 255, message up to 2000.</p>
      <?php endif; ?>
      <form id="contactForm" action="process_contact.php" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group" id="group-firstName">
            <label for="firstName">First Name</label>
            <input type="text" id="firstName" name="firstName" placeholder="Serena" maxlength="100" required>
            <span class="form-error">Please enter your first name.</span>
          </div>

          <div class="form-group" id="group-lastName">
            <label for="lastName">Last Name</label>
            <input type="text" id="lastName" name="lastName" placeholder="Dela Cruz" maxlength="100" required>
            <span class="form-error">Please enter your last name.</span>
          </div>
        </div>

        <div class="form-group" id="group-email">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email" placeholder="you@gmail.com" maxlength="255" required>
          <span class="form-error">Please enter a valid email address.</span>
        </div>

        <div class="form-group" id="group-concern">
          <label for="concern">What's this about?</label>
          <select id="concern" name="concern" required>
            <option value="" disabled selected>Choose a concern.ᐟ</option>
            <option value="Product Inquiry">Product Inquiry</option>
            <option value="Custom Order">Custom Order</option>
            <option value="Bulk Order">Bulk Order</option>
            <option value="Complaint">Complaint / Feedback</option>
            <option value="Other">Other</option>
          </select>
          <span class="form-error">Please choose a concern. :3</span>
        </div>

        <div class="form-group" id="group-message">
          <label for="message">Message</label>
          <textarea id="message" name="message" placeholder="Tell us more here.ᐟ" maxlength="2000" required></textarea>
          <span class="form-error">Please write a short message.</span>
        </div>

        
        <!-- Honeypot: hidden from people, tempting for bots. Leave empty. -->
        <div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
          <label for="website">Leave this field empty</label>
          <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
        </div>

        <button type="submit" class="form-submit">Send Message ʚɞ</button>
      </form>
      <?php else: ?>
      <div class="form-success show" id="formSuccess">
        🍓 Thank you, <span id="successName"><?= htmlspecialchars($success['name']) ?></span>! Your message has been received.<br>
        We'll reply to you at <span id="successEmail"><?= htmlspecialchars($success['email']) ?></span> soon.ᐟ
      </div>
      <?php endif; ?>
    </div>

    <p class="contact-other-ways">or reach us here.ᐟ </p>
  </div>

    <div class="contact-container">
    <a class="contact-box" href="mailto:beedsberryyy@gmail.com">
      <img src="image/email.jpg" alt="Email Icon">
      <p> 𝄞 | beedsberryyy@gmail.com.com</p>
    </a>

    <a class="contact-box" href="https://www.facebook.com/share/1JgEw2j7X2/" target="_blank" rel="noopener">
      <img src="image/facebook.jpg" alt="Facebook Icon">
      <p> ꪆৎ | Beedsberry</p>
    </a>

    <a class="contact-box" href="https://www.instagram.com/jj.eah?hvrq=b3c2b3JnaXpzNzN0" target="_blank" rel="noopener">
      <img src="image/instagram.jpg" alt="Instagram Icon">
      <p> ꩜ | jj.eah</p>
    </a>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>

  <script src="main.js"></script>
  <?php if (!$success): ?><script src="contact.js"></script><?php endif; ?>
</body>
</html>
