<?php
/**
 * SEO landing page.
 * Expects: serviceLabel, phrase, location, locSlug, serviceSlug, vehicles, services, locations,
 *          faqs, minDay, minHour, selfDrive
 */
$siteName = setting('site_name', 'Dwarka Rental');
$sym      = setting('currency_symbol', '₹');
$rs       = static fn($n): string => $sym . number_format((float)$n, 0);
$wa       = setting('contact_whatsapp');
$mobile   = setting('contact_mobile');
$waText   = rawurlencode("Hi, I want {$phrase} in {$location}. Please share availability.");
$hasHour  = (bool)array_filter($vehicles, static fn($v) => (float)$v['price_hour'] > 0);
$hasDep   = (bool)array_filter($vehicles, static fn($v) => (float)$v['deposit'] > 0);
?>
<section style="background:linear-gradient(135deg,var(--p),#151a3a 120%);color:#fff">
  <div class="container py-4 text-center">
    <span class="jai" style="color:var(--gold)">🙏 Jai Dwarkadhish</span>
    <h1 class="mt-1" style="font-size:26px"><?= e(ucfirst($phrase)) ?> in <span style="color:var(--gold)"><?= e($location) ?></span></h1>
    <?php if ($minDay > 0): ?>
      <p class="mb-1" style="font-size:18px;font-weight:700">From <?= e($rs($minDay)) ?>/day<?php if ($minHour > 0): ?> · <?= e($rs($minHour)) ?>/hour<?php endif; ?></p>
    <?php endif; ?>
    <p style="opacity:.9;margin:0"><?= e($serviceLabel) ?> in <?= e($location) ?>, Devbhoomi Dwarka — verified vehicles, no hidden charges, book online in 2 minutes.</p>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
      <a href="#price-list" class="btn btn-light btn-sm tap"><i class="bi bi-tag"></i>&nbsp;See price list</a>
      <?php if ($wa): ?><a href="https://wa.me/91<?= e($wa) ?>?text=<?= e($waText) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm tap"><i class="bi bi-whatsapp"></i>&nbsp;WhatsApp</a><?php endif; ?>
      <?php if ($mobile): ?><a href="tel:<?= e($mobile) ?>" class="btn btn-outline-light btn-sm tap"><i class="bi bi-telephone"></i>&nbsp;Call now</a><?php endif; ?>
    </div>
  </div>
</section>

<div class="container py-4">
  <nav class="small text-muted mb-3" aria-label="breadcrumb">
    <a href="<?= e(base_url('/')) ?>">Home</a> › <a href="<?= e(base_url('/vehicles')) ?>">Vehicles</a> › <?= e($serviceLabel) ?> in <?= e($location) ?>
  </nav>

  <h2 class="section-title mb-3"><?= e($serviceLabel) ?> options in <?= e($location) ?></h2>
  <div class="row g-3">
    <?php if (!$vehicles): ?>
      <div class="col-12 text-center text-muted py-3">Vehicles coming soon — <a href="<?= e(base_url('/vehicles')) ?>">browse all vehicles</a> or contact us on WhatsApp.</div>
    <?php endif; ?>
    <?php foreach ($vehicles as $v): ?>
      <div class="col-6 col-lg-3">
        <div class="veh-card h-100">
          <a href="<?= e(base_url('/vehicle/'.$v['id'])) ?>" class="imgwrap d-flex align-items-center justify-content-center" style="background:linear-gradient(135deg,#eef2f8,#dbe4f0)">
            <?php if ($v['main_image']): ?><img src="<?= e(upload_url($v['main_image'])) ?>" loading="lazy" alt="<?= e($v['name']) ?> on rent in <?= e($location) ?>">
            <?php else: ?><i class="bi bi-scooter" style="font-size:44px;color:#9db0c8"></i><?php endif; ?>
            <span class="pill position-absolute top-0 start-0 m-2" style="background:rgba(0,0,0,.6);color:#fff"><?= e($v['category_name']) ?></span>
          </a>
          <div class="p-2 p-md-3">
            <h3 class="fw-semibold text-truncate mb-0" style="font-size:16px"><?= e($v['name']) ?></h3>
            <div class="mt-1"><span class="price-tag fs-5"><?= e($rs($v['price_day'])) ?></span><span class="text-muted small">/day</span></div>
            <a href="<?= e(base_url('/vehicle/'.$v['id'])) ?>" class="btn btn-primary btn-sm w-100 mt-2 tap">Book now</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($vehicles): ?>
  <!-- Price list: answers "price per day" searches directly -->
  <div class="card border-0 shadow-soft mt-4" id="price-list" style="border-radius:16px;scroll-margin-top:70px"><div class="card-body">
    <h2 class="section-title mb-2"><?= e($serviceLabel) ?> price in <?= e($location) ?> (<?= date('Y') ?>)</h2>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-1">
        <thead><tr>
          <th>Vehicle</th>
          <?php if ($hasHour): ?><th class="text-end">Per hour</th><?php endif; ?>
          <th class="text-end">Per day</th>
          <?php if ($hasDep): ?><th class="text-end">Deposit</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($vehicles as $v): ?>
          <tr>
            <td><a href="<?= e(base_url('/vehicle/'.$v['id'])) ?>"><?= e($v['name']) ?></a></td>
            <?php if ($hasHour): ?><td class="text-end"><?= (float)$v['price_hour'] > 0 ? e($rs($v['price_hour'])) : '—' ?></td><?php endif; ?>
            <td class="text-end fw-semibold"><?= e($rs($v['price_day'])) ?></td>
            <?php if ($hasDep): ?><td class="text-end"><?= (float)$v['deposit'] > 0 ? e($rs($v['deposit'])) : '—' ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="text-muted small mb-0">Live prices from our booking system<?= $hasDep ? ' — the deposit is refundable' : '' ?>. No hidden charges.</p>
  </div></div>
  <?php endif; ?>

  <div class="card border-0 shadow-soft mt-4" style="border-radius:16px"><div class="card-body">
    <h2 class="section-title mb-2">How to book <?= e($phrase) ?> in <?= e($location) ?></h2>
    <ol class="text-muted small mb-0 ps-3">
      <li>Choose your vehicle from the list above.</li>
      <li>Select pickup date &amp; time and see the final price.</li>
      <li>Confirm online — you get the booking confirmation instantly.</li>
      <li>Collect the vehicle near Dwarkadhish Temple, Gomti Ghat or the bus stand<?= $selfDrive ? ' and start your ride' : '' ?>.</li>
    </ol>
  </div></div>

  <div class="card border-0 shadow-soft mt-4" style="border-radius:16px"><div class="card-body">
    <h2 class="section-title mb-2"><?= e($serviceLabel) ?> near <?= $locSlug === 'dwarka' ? 'Dwarkadhish Temple, Dwarka' : e($location) . ', Dwarka' ?></h2>
    <p class="text-muted small mb-0">
      Looking for <strong><?= e($phrase) ?> in <?= e($location) ?></strong>? <?= e($siteName) ?> offers affordable,
      verified <?= e(strtolower($serviceLabel)) ?> for <strong>Dwarkadhish Temple darshan</strong>, local sightseeing and
      <?php if ($selfDrive): ?>rides from <?= e($location) ?> to Nageshwar Jyotirlinga, Rukmini Temple, Gopi Talav, Shivrajpur Beach, Okha and Beyt Dwarka.
      <?php else: ?>outstation trips from <?= e($location) ?> to Somnath, Okha, Nageshwar Jyotirlinga, Beyt Dwarka, Jamnagar, Rajkot and Porbandar.
      <?php endif; ?>Book online in minutes and travel with confidence.
    </p>
  </div></div>

  <?php if (!empty($faqs)): ?>
  <div class="mt-4">
    <h2 class="section-title mb-2"><?= e($serviceLabel) ?> in <?= e($location) ?> — FAQs</h2>
    <?php foreach ($faqs as $i => $f): ?>
      <details class="card border-0 shadow-soft mb-2" style="border-radius:14px"<?= $i === 0 ? ' open' : '' ?>>
        <summary class="card-body py-3 fw-semibold" style="cursor:pointer"><?= e($f[0]) ?></summary>
        <div class="card-body pt-0 text-muted small"><?= e($f[1]) ?></div>
      </details>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Internal links (SEO) -->
  <div class="mt-4">
    <h3 class="fw-bold" style="font-size:16px">Popular searches</h3>
    <div class="d-flex flex-wrap gap-1 mt-2">
      <?php foreach ($services as $sSlug => $s): if ($sSlug === $serviceSlug) continue; ?>
        <a class="pill text-decoration-none" style="background:#eef2f8;color:var(--muted)" href="<?= e(base_url('/rent/'.$sSlug.'-in-'.$locSlug)) ?>"><?= e($s[0]) ?> in <?= e($location) ?></a>
      <?php endforeach; ?>
      <?php foreach ($locations as $lSlug => $lName): if ($lSlug === $locSlug) continue; ?>
        <a class="pill text-decoration-none" style="background:#eef2f8;color:var(--muted)" href="<?= e(base_url('/rent/'.$serviceSlug.'-in-'.$lSlug)) ?>"><?= e($serviceLabel) ?> in <?= e($lName) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
