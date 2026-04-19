<?php
require 'config.php';

$pageTitle  = 'Help & Support';
$activePage = 'help';
require 'includes/header.php';
?>

<div class="page-header">
  <button class="back-btn" onclick="history.back()">←</button>
  <div>
    <div class="page-title">❓ Help & Support</div>
    <div class="page-sub">Find answers, guides, and contact support</div>
  </div>
</div>

<main class="main-content">

  <!-- HERO SEARCH -->
  <div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));border-radius:var(--radius-lg);padding:36px 28px;text-align:center;margin-bottom:28px;">
    <div style="font-size:2rem;margin-bottom:10px;">🏠</div>
    <h2 style="color:white;font-size:1.4rem;margin-bottom:8px;">How can we help you?</h2>
    <p style="color:rgba(255,255,255,0.8);font-size:0.88rem;margin-bottom:20px;">Search our knowledge base or browse topics below</p>
    <div style="max-width:480px;margin:0 auto;position:relative;">
      <input type="text" id="helpSearch" placeholder="Search for help topics..."
             oninput="filterFaq(this.value)"
             style="width:100%;padding:13px 18px 13px 44px;border-radius:30px;border:none;
                    font-size:0.9rem;outline:none;font-family:inherit;" />
      <span style="position:absolute;left:16px;top:50%;transform:translateY(-50%);font-size:1rem;">🔍</span>
    </div>
  </div>

  <!-- QUICK LINKS -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:28px;">
    <?php $topics = [
      ['icon'=>'🏠','label'=>'Buying Property',  'color'=>'#dbeafe','tc'=>'#2563eb','anchor'=>'buying'],
      ['icon'=>'💰','label'=>'Selling Property', 'color'=>'#dcfce7','tc'=>'#15803d','anchor'=>'selling'],
      ['icon'=>'💳','label'=>'Payments',         'color'=>'#fef3c7','tc'=>'#b45309','anchor'=>'payments'],
      ['icon'=>'👤','label'=>'My Account',       'color'=>'#f3e8ff','tc'=>'#7c3aed','anchor'=>'account'],
    ]; ?>
    <?php foreach ($topics as $t): ?>
    <a href="#<?= $t['anchor'] ?>" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);
       padding:18px;text-align:center;text-decoration:none;transition:all 0.2s;"
       onmouseover="this.style.borderColor='var(--primary)';this.style.transform='translateY(-2px)'"
       onmouseout="this.style.borderColor='var(--gray-200)';this.style.transform=''">
      <div style="width:44px;height:44px;border-radius:50%;background:<?= $t['color'] ?>;
                  display:flex;align-items:center;justify-content:center;margin:0 auto 10px;font-size:1.2rem;">
        <?= $t['icon'] ?>
      </div>
      <div style="font-weight:700;font-size:0.83rem;color:<?= $t['tc'] ?>;"><?= $t['label'] ?></div>
    </a>
    <?php endforeach; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

    <!-- FAQ SECTION -->
    <div>
      <?php
      $sections = [
        ['id'=>'buying','icon'=>'🏠','title'=>'Buying Property','faqs'=>[
          ['q'=>'How do I search for properties?','a'=>'Use the Buy Property page to browse all listings. You can filter by type (villa, apartment, house, land, commercial), city, price range, and more. Click any property card to view full details.'],
          ['q'=>'How do I book an appointment to visit a property?','a'=>'Open any property detail page and click the green "📅 Book Appointment" button. Fill in your name, phone, preferred visit date, and complete the ৳500 booking fee via SSLCommerz. You will receive an invoice immediately after payment.'],
          ['q'=>'What is the booking fee?','a'=>'The booking fee is ৳500 per appointment. This confirms your visit slot and is fully refundable if cancelled at least 48 hours before the visit date.'],
          ['q'=>'Can I save properties to view later?','a'=>'Yes! Click the "🤍 Save to Wishlist" button on any property detail page. Access all your saved properties from the Wishlist page in the navigation menu.'],
          ['q'=>'How do I contact a property agent?','a'=>'Every property detail page shows a "HomeLandBD Agent" card. Book an appointment and our verified agent will contact you to confirm the visit details.'],
        ]],
        ['id'=>'selling','icon'=>'💰','title'=>'Selling Property','faqs'=>[
          ['q'=>'How do I list my property?','a'=>'Go to Sell Property from the navigation menu. Fill in all property details including title, type, price, address, features, and upload a photo. Your listing goes live immediately after submission.'],
          ['q'=>'Is there a fee to list a property?','a'=>'No! Listing your property on HomeLandBD is completely free. We only charge a booking fee when buyers schedule appointments.'],
          ['q'=>'How do I edit or remove my listing?','a'=>'Go to My Profile and find your listing under "Recent Listings". You can manage all your listings from the Sell Property page.'],
          ['q'=>'What property types can I list?','a'=>'You can list Villas, Apartments, Houses, Commercial Spaces, and Land. Each type has specific fields like bedrooms, bathrooms, area, and more.'],
        ]],
        ['id'=>'payments','icon'=>'💳','title'=>'Payments & Invoices','faqs'=>[
          ['q'=>'What payment methods are accepted?','a'=>'We accept all major payment methods via SSLCommerz including Visa, MasterCard, bKash, Nagad, Rocket, Dutch Bangla, and internet banking from all major Bangladeshi banks.'],
          ['q'=>'Where can I view my payment history?','a'=>'Go to Payment History from the side menu. All your appointment bookings, payment status, and invoice download links are listed there.'],
          ['q'=>'How do I download my invoice?','a'=>'After a successful payment, you will be taken to the success page where you can click "📄 Download Invoice". You can also download it anytime from Payment History → click the Invoice link next to any completed payment.'],
          ['q'=>'Is my payment information secure?','a'=>'Yes. All payments are processed by SSLCommerz, a PCI-DSS certified payment gateway. HomeLandBD never stores your card details.'],
          ['q'=>'What if my payment fails?','a'=>'If payment fails, no charge is made. Simply go back to the property page and try booking again. Check your card details or try a different payment method.'],
        ]],
        ['id'=>'account','icon'=>'👤','title'=>'My Account','faqs'=>[
          ['q'=>'How do I create an account?','a'=>'Click Sign In / Register from any page, then select the "Create Account" tab. Fill in your name, email, NID number, and password. A 6-digit OTP will be sent to your email to verify your account.'],
          ['q'=>'What is the NID number used for?','a'=>'Your National Identity (NID) number is required for account verification and appears on invoices for official records. It is stored securely and cannot be changed after registration.'],
          ['q'=>'How do I change my password?','a'=>'Go to Settings → Security section. Enter your current password, then your new password twice and click "Update Password".'],
          ['q'=>'How do I upload a profile picture?','a'=>'Go to My Profile. The first section is "📸 Profile Picture" where you can choose and upload any JPG, PNG, or WEBP image under 2MB.'],
          ['q'=>'What happens if I delete my account?','a'=>'Deleting your account permanently removes all your data including properties, investments, payment history, wishlist, and personal information. This action cannot be undone.'],
          ['q'=>'I forgot my password. What do I do?','a'=>'On the login page, click "Forgot password?" link. A reset link will be sent to your registered email address. Check your inbox and follow the instructions.'],
        ]],
      ];
      ?>

      <?php foreach ($sections as $section): ?>
      <div id="<?= $section['id'] ?>" style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:24px;margin-bottom:18px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--gray-100);">
          <span style="font-size:1.3rem;"><?= $section['icon'] ?></span>
          <h3 style="font-size:1rem;font-weight:800;"><?= $section['title'] ?></h3>
          <span style="margin-left:auto;background:var(--primary-light);color:var(--primary);font-size:0.72rem;font-weight:700;padding:3px 8px;border-radius:20px;">
            <?= count($section['faqs']) ?> articles
          </span>
        </div>

        <div class="faq-list">
          <?php foreach ($section['faqs'] as $i => $faq): ?>
          <div class="faq-item" data-text="<?= strtolower(e($faq['q'].' '.$faq['a'])) ?>"
               style="border-bottom:<?= $i < count($section['faqs'])-1 ? '1px solid var(--gray-100)' : 'none' ?>;">
            <button onclick="toggleFaq(this)"
                    style="width:100%;text-align:left;background:none;border:none;padding:14px 0;
                           cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px;
                           font-family:inherit;font-size:0.88rem;font-weight:700;color:var(--gray-800);">
              <span><?= e($faq['q']) ?></span>
              <span class="faq-chevron" style="font-size:0.8rem;color:var(--primary);flex-shrink:0;transition:transform 0.2s;">▼</span>
            </button>
            <div class="faq-answer" style="display:none;padding:0 0 14px 0;font-size:0.85rem;color:var(--gray-600);line-height:1.7;">
              <?= e($faq['a']) ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- SIDEBAR: CONTACT + LINKS -->
    <div style="position:sticky;top:80px;">

      <!-- CONTACT CARD -->
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:22px;margin-bottom:16px;">
        <h4 style="margin-bottom:4px;">💬 Still need help?</h4>
        <p style="font-size:0.8rem;color:var(--gray-500);margin-bottom:18px;">Our support team is available Saturday–Thursday, 9am–6pm BDT</p>

        <div style="display:flex;flex-direction:column;gap:10px;">
          <a href="mailto:support@homelandbd.com"
             style="display:flex;align-items:center;gap:10px;padding:12px 14px;background:var(--gray-50);
                    border-radius:var(--radius);text-decoration:none;color:var(--gray-700);font-size:0.83rem;font-weight:600;">
            <span style="font-size:1.1rem;">📧</span>
            <div>
              <div style="font-weight:700;font-size:0.82rem;">Email Support</div>
              <div style="font-size:0.75rem;color:var(--gray-400);">support@homelandbd.com</div>
            </div>
          </a>
          <a href="tel:+8801700000000"
             style="display:flex;align-items:center;gap:10px;padding:12px 14px;background:var(--gray-50);
                    border-radius:var(--radius);text-decoration:none;color:var(--gray-700);font-size:0.83rem;font-weight:600;">
            <span style="font-size:1.1rem;">📞</span>
            <div>
              <div style="font-weight:700;font-size:0.82rem;">Phone Support</div>
              <div style="font-size:0.75rem;color:var(--gray-400);">+880 1700-000000</div>
            </div>
          </a>
          <a href="#" onclick="showToast('Live chat coming soon!','success');return false;"
             style="display:flex;align-items:center;gap:10px;padding:12px 14px;
                    background:var(--primary-light);border-radius:var(--radius);
                    text-decoration:none;color:var(--primary);font-size:0.83rem;font-weight:600;">
            <span style="font-size:1.1rem;">💬</span>
            <div>
              <div style="font-weight:700;font-size:0.82rem;">Live Chat</div>
              <div style="font-size:0.75rem;color:var(--primary);opacity:0.7;">Coming soon</div>
            </div>
          </a>
        </div>
      </div>

      <!-- QUICK LINKS -->
      <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);padding:22px;margin-bottom:16px;">
        <h4 style="margin-bottom:14px;">🔗 Quick Links</h4>
        <?php $links = [
          ['href'=>'buy.php',            'icon'=>'🏠','label'=>'Browse Properties'],
          ['href'=>'sell.php',           'icon'=>'💰','label'=>'List a Property'],
          ['href'=>'payment_history.php','icon'=>'💳','label'=>'Payment History'],
          ['href'=>'profile.php',        'icon'=>'👤','label'=>'My Profile'],
          ['href'=>'settings.php',       'icon'=>'⚙', 'label'=>'Settings'],
          ['href'=>'about.php',          'icon'=>'ℹ', 'label'=>'About HomeLandBD'],
        ]; ?>
        <?php foreach ($links as $link): ?>
        <a href="<?= $link['href'] ?>"
           style="display:flex;align-items:center;gap:8px;padding:8px 0;text-decoration:none;
                  color:var(--gray-600);font-size:0.83rem;font-weight:600;border-bottom:1px solid var(--gray-100);"
           onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--gray-600)'">
          <span><?= $link['icon'] ?></span> <?= $link['label'] ?>
          <span style="margin-left:auto;color:var(--gray-300);">›</span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- RESPONSE TIME -->
      <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:var(--radius-lg);padding:18px;text-align:center;">
        <div style="font-size:1.5rem;margin-bottom:6px;">⚡</div>
        <div style="font-weight:700;font-size:0.88rem;color:#15803d;">Fast Response</div>
        <div style="font-size:0.75rem;color:#16a34a;margin-top:4px;">Average reply within 2 hours</div>
      </div>

    </div>
  </div>

</main>

<footer class="footer">© <?= date('Y') ?> HomeLandBD. All rights reserved.</footer>
<div id="toast" class="toast"></div>
<script src="app.js"></script>
<script>
function toggleFaq(btn) {
  var answer  = btn.nextElementSibling;
  var chevron = btn.querySelector('.faq-chevron');
  var open    = answer.style.display !== 'none';
  answer.style.display  = open ? 'none' : 'block';
  chevron.style.transform = open ? '' : 'rotate(180deg)';
  chevron.style.color     = open ? 'var(--primary)' : 'var(--primary-dark)';
}

function filterFaq(query) {
  query = query.toLowerCase().trim();
  document.querySelectorAll('.faq-item').forEach(function(item) {
    var text = item.getAttribute('data-text') || '';
    item.style.display = (!query || text.includes(query)) ? '' : 'none';
  });
  // Show/hide section cards if all FAQs hidden
  document.querySelectorAll('.faq-list').forEach(function(list) {
    var visible = Array.from(list.querySelectorAll('.faq-item')).some(i => i.style.display !== 'none');
    list.closest('[id]').style.display = visible ? '' : 'none';
  });
}
</script>
</body></html>
