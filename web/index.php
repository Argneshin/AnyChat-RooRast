<?php
require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

layout_start('RastChat — راست‌چت');
?>
<section class="hero">
  <h1>راست‌چت | RastChat</h1>
  <p>فضایی امن برای گفتن حرف‌های راست. پیام ناشناس بفرست، پیام ناشناس بگیر، بدون قضاوت.</p>
  <p style="margin-top:20px">
    <a class="btn" href="https://t.me/<?php echo H::e((string) (H::$cfg['bot']['username'] ?? '')); ?>">شروع در تلگرام</a>
  </p>
  <p style="margin-top:12px">
    <span class="badge">RooRast</span>
    <span class="badge">RRast.ir</span>
  </p>
</section>
<div class="container">
  <div class="grid">
    <div class="card">
      <h3>🔗 لینک ناشناس</h3>
      <p>لینک اختصاصی خودت را بساز و بفرست تا دیگران بی‌نام به تو پیام دهند.</p>
    </div>
    <div class="card">
      <h3>📥 نجوا</h3>
      <p>بدون لینک، پیام ناشناس به یک نفر تصادفی بفرست.</p>
    </div>
    <div class="card">
      <h3>🌙 حالت خواب</h3>
      <p>لینک خود را در ساعات مشخص خاموش کن.</p>
    </div>
    <div class="card">
      <h3>🌟 معافیت با استارز</h3>
      <p>با استارز، از فیلتر پیشرفته معاف شو.</p>
    </div>
  </div>
</div>
<?php layout_end(); ?>
