<?php $title = 'Live school bus tracking for Nigeria'; $bodyClass = 'page-landing'; require __DIR__ . '/partials/head.php'; $u = user(); ?>
<header class="topnav" id="topnav">
  <a class="brand" href="<?= url() ?>" aria-label="SchoolRun NG home"><span class="brand-mark" aria-hidden="true"></span>SchoolRun<b>NG</b></a>
  <nav class="topnav-links" aria-label="Sections">
    <a href="#run">A morning run</a>
    <a href="#people">Who it is for</a>
    <a href="#safety">Safety rules</a>
    <a href="#coverage">Coverage</a>
  </nav>
  <a class="btn btn-ink btn-sm" href="<?= url($u ? home_for($u) : 'login') ?>"><?= $u ? 'Open my dashboard' : 'Sign in' ?></a>
</header>

<main id="main">
<section class="hero">
  <svg class="hero-paths" viewBox="0 0 1440 760" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <path d="M-40 620 C 260 560, 380 700, 640 610 S 1040 420, 1500 500"/>
    <path d="M-40 420 C 200 300, 420 460, 700 360 S 1180 180, 1500 260"/>
    <path d="M-40 200 C 300 120, 520 260, 820 150 S 1240 40, 1500 90"/>
    <path d="M280 -40 C 340 200, 180 380, 320 800"/>
    <path d="M1080 -40 C 1000 240, 1180 460, 1060 800"/>
  </svg>
  <div class="hero-copy">
    <h1 class="display reveal-lines"><span><i>Know where the</i></span><span><i>school bus is,</i></span><span><i>every minute</i></span><span><i>of the run.</i></span></h1>
    <p class="lede">SchoolRun NG puts each school bus on a live map for parents and for the school. You get a message when the bus sets off, when it is five minutes from your stop, and when your child is in school.</p>
    <div class="hero-actions">
      <a class="btn btn-yellow btn-lg" href="<?= url('login') ?>">Sign in to track a bus</a>
      <a class="btn btn-ghost btn-lg" href="#run">See a morning run</a>
    </div>
    <p class="hero-note"><?= $stats['schools'] ?> schools, <?= $stats['buses'] ?> buses and <?= $stats['pupils'] ?> pupils on the demonstration network, from Lagos to Bauchi.</p>
  </div>

  <div class="hero-demo beam" aria-label="Demonstration of a bus moving along its route">
    <div class="demo-map">
      <svg viewBox="0 0 520 420" aria-hidden="true">
        <g class="demo-blocks">
          <rect x="20" y="24" width="120" height="70" rx="10"/><rect x="160" y="24" width="90" height="110" rx="10"/><rect x="270" y="24" width="140" height="60" rx="10"/><rect x="430" y="24" width="70" height="130" rx="10"/>
          <rect x="20" y="114" width="120" height="110" rx="10"/><rect x="160" y="154" width="90" height="70" rx="10"/><rect x="270" y="104" width="140" height="120" rx="10"/><rect x="430" y="174" width="70" height="100" rx="10"/>
          <rect x="20" y="244" width="80" height="150" rx="10"/><rect x="120" y="244" width="130" height="80" rx="10"/><rect x="270" y="244" width="140" height="70" rx="10"/><rect x="120" y="344" width="130" height="50" rx="10"/><rect x="270" y="334" width="230" height="60" rx="10"/>
        </g>
        <path id="demo-route" class="demo-route-base" d="M40 372 L110 372 Q150 372 150 332 L150 264 Q150 234 180 234 L230 234 Q260 234 260 204 L260 124 Q260 94 290 94 L390 94 Q420 94 420 124 L420 150 Q420 164 434 164 L470 164"/>
        <path id="demo-done" class="demo-route-done" d="M40 372 L110 372 Q150 372 150 332 L150 264 Q150 234 180 234 L230 234 Q260 234 260 204 L260 124 Q260 94 290 94 L390 94 Q420 94 420 124 L420 150 Q420 164 434 164 L470 164"/>
        <g class="demo-stops">
          <circle cx="110" cy="372" r="7"/><circle cx="150" cy="290" r="7"/><circle cx="260" cy="170" r="7"/><circle cx="350" cy="94" r="7"/>
        </g>
        <g class="demo-school" transform="translate(470 164)"><circle r="15"/><path d="M-8 -1 0 -6l8 5-8 5-8-5Zm3.5 3v4c3 2 6 2 9 0V2" /></g>
        <g id="demo-bus" class="demo-bus"><circle class="demo-bus-ring" r="16"/><rect x="-13" y="-8" width="26" height="16" rx="5"/><rect x="2" y="-5.5" width="7" height="11" rx="2" class="demo-bus-glass"/></g>
      </svg>
      <div class="demo-eta">
        <?= plate('LSR-204XA') ?>
        <div><strong id="demo-eta-num">6</strong> <span>min to <b id="demo-eta-stop">Ojuelegba</b></span></div>
      </div>
    </div>
    <ol class="demo-feed" id="demo-feed" aria-hidden="true"></ol>
  </div>
</section>

<section class="section" id="run">
  <div class="section-head">
    <h2>One morning run, as it happens</h2>
    <p>The bus reports its position every few seconds. The system works out how far along the route it is and tells the right people at the right moment.</p>
  </div>
  <ol class="runline">
    <li><time>06:30</time><h3>The driver starts the run</h3><p>One tap on the driver's phone. Parents on the route are told the bus has set off.</p></li>
    <li><time>06:41</time><h3>Five minutes from your stop</h3><p>A geofence around each stop triggers the message, so your child is ready at the right time, not waiting by the road.</p></li>
    <li><time>06:46</time><h3>Your child boards</h3><p>The driver ticks the pupil off the list and you get a confirmation with the time.</p></li>
    <li><time>06:58</time><h3>Traffic on the way</h3><p>If the bus falls 10 minutes behind its timetable, parents still waiting and the school are both told.</p></li>
    <li><time>07:12</time><h3>Safely in school</h3><p>The bus enters the school geofence. The run is closed and saved for the record.</p></li>
  </ol>
</section>

<section class="section" id="people">
  <div class="section-head">
    <h2>Three people, three screens</h2>
    <p>Everyone signs in at the same address and lands on the screen made for their job.</p>
  </div>
  <div class="people">
    <article class="person person-parent spot">
      <div class="person-text">
        <h3>Parents</h3>
        <p>See the bus move on the map, the minutes left to your stop, and every message about your child's trip in one list. Call the driver with one tap.</p>
      </div>
      <div class="mock mock-phone" aria-hidden="true">
        <div class="mock-eta"><small>Bus arrives at Ojuelegba in</small><strong>4 min</strong></div>
        <ul class="mock-stops"><li class="done">Bode Thomas Junction</li><li class="done">Masha Roundabout</li><li class="next">Ojuelegba Under Bridge</li><li>Empire, Jibowu</li><li>School</li></ul>
      </div>
    </article>
    <article class="person person-school spot">
      <div class="person-text">
        <h3>School management</h3>
        <p>Every bus on one map. Add buses, drivers, routes and pupils, message parents, and review past runs with their full GPS trail.</p>
      </div>
      <div class="mock mock-table" aria-hidden="true">
        <div><?= plate('ABJ-731RB') ?><span>Gwarinpa to Wuse</span><em class="tag tag-good">On time</em></div>
        <div><?= plate('KAN-640KN') ?><span>Hotoro to Nassarawa</span><em class="tag tag-warn">12 min late</em></div>
        <div><?= plate('PHC-907RV') ?><span>Rumuokoro to Old GRA</span><em class="tag tag-bad">Off route</em></div>
      </div>
    </article>
    <article class="person person-driver spot">
      <div class="person-text">
        <h3>Drivers</h3>
        <p>Start the run, tick pupils on and off, and hold the SOS button if something goes wrong. The phone sends the location by itself.</p>
      </div>
      <div class="mock mock-driver" aria-hidden="true"><span class="mock-btn">Start morning run</span><span class="mock-sos">SOS</span></div>
    </article>
  </div>
</section>

<section class="band" id="safety">
  <div class="section-head">
    <h2>Five rules watch every bus</h2>
    <p>Each GPS reading is checked against the approved route and timetable. When a rule is broken, the school hears about it at once.</p>
  </div>
  <div class="rules">
    <article class="rule spot"><?= icon('route') ?><h3>Off the approved route</h3><p>More than 250 metres from the route for three readings in a row raises an alert to the school.</p></article>
    <article class="rule spot"><?= icon('clock') ?><h3>Running late</h3><p>Ten minutes behind the timetable sends a delay notice to the school and to parents still waiting.</p></article>
    <article class="rule spot"><?= icon('signal') ?><h3>Signal lost</h3><p>No reading for 90 seconds marks the bus as silent and keeps its last known position on the map.</p></article>
    <article class="rule spot"><?= icon('wheel') ?><h3>Speeding</h3><p>Above 60 km/h for three readings is reported to the transport officer.</p></article>
    <article class="rule rule-sos spot"><?= icon('alert') ?><h3>Driver SOS</h3><p>The emergency button alerts the school and every parent on that bus, with the exact location.</p></article>
  </div>
</section>

<section class="section coverage" id="coverage">
  <div class="coverage-text">
    <h2>Built for Nigerian roads, in every zone</h2>
    <p>The demonstration network has one school in each of the six geopolitical zones. A school anywhere in the country can be added with its own routes, buses and families.</p>
    <ul class="zones">
      <?php foreach ($schools as $s): ?>
        <li><strong><?= e($s['City']) ?></strong><span><?= e($s['Name']) ?></span><em><?= e($s['Zone']) ?></em></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="coverage-map"><?= nigeria_map($schools) ?></div>
</section>

<section class="cta">
  <h2>Try it with the demo accounts</h2>
  <p>Sign in as a parent, a driver or the school, start a simulated run, and watch all three screens update together.</p>
  <a class="btn btn-yellow btn-lg" href="<?= url('login') ?>">Sign in</a>
</section>
</main>

<footer class="footer">
  <span class="brand"><span class="brand-mark" aria-hidden="true"></span>SchoolRun<b>NG</b></span>
  <p>Design and implementation of a school bus tracking system for parents and school management. Department of Computer Science, Yaba College of Technology.</p>
</footer>

<?php ob_start(); ?>
<script>
(function () {
  // hero demonstration: a bus drives the drawn route and the messages arrive as it passes each stop
  var route = document.getElementById('demo-route'), done = document.getElementById('demo-done'), bus = document.getElementById('demo-bus');
  var feed = document.getElementById('demo-feed'), etaNum = document.getElementById('demo-eta-num'), etaStop = document.getElementById('demo-eta-stop');
  if (!route) return;
  var len = route.getTotalLength();
  done.style.strokeDasharray = len; done.style.strokeDashoffset = len;
  var steps = [
    { at: 0.00, kind: 'info', text: 'Bus LSR-204XA has started the morning run.', stop: 'Bode Thomas', eta: 3 },
    { at: 0.10, kind: 'good', text: 'Arrived at Bode Thomas Junction.', stop: 'Masha', eta: 4 },
    { at: 0.30, kind: 'good', text: 'Arrived at Masha Roundabout.', stop: 'Ojuelegba', eta: 6 },
    { at: 0.42, kind: 'info', text: 'About 5 min from Ojuelegba. Please have Tobi ready.', stop: 'Ojuelegba', eta: 5 },
    { at: 0.56, kind: 'good', text: 'Tobi boarded the bus at 06:46.', stop: 'Empire', eta: 4 },
    { at: 0.76, kind: 'good', text: 'Arrived at Empire, Jibowu.', stop: 'school', eta: 3 },
    { at: 0.985, kind: 'good', text: 'Arrived at school. All pupils are safely in.', stop: 'school', eta: 0 }
  ];
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var D = 17000, start = null, shown = -1, cycle = 0;
  function place(p) {
    var pt = route.getPointAtLength(len * p), a = route.getPointAtLength(Math.min(len, len * p + 2));
    var ang = Math.atan2(a.y - pt.y, a.x - pt.x) * 180 / Math.PI;
    bus.setAttribute('transform', 'translate(' + pt.x + ' ' + pt.y + ') rotate(' + ang + ')');
    done.style.strokeDashoffset = len * (1 - p);
  }
  function show(i) {
    var s = steps[i], li = document.createElement('li');
    li.className = 'demo-msg is-' + s.kind; li.textContent = s.text;
    feed.prepend(li);
    while (feed.children.length > 3) feed.lastChild.remove();
    etaStop.textContent = s.stop; etaNum.textContent = s.eta;
  }
  if (reduce) { place(0.5); show(2); show(3); show(4); return; }
  function frame(t) {
    if (start === null) start = t;
    var p = ((t - start) % (D + 2600)) / D;
    if (p > 1) { p = 1; }
    var c = Math.floor((t - start) / (D + 2600));
    if (c !== cycle) { cycle = c; shown = -1; feed.innerHTML = ''; }
    place(p);
    while (shown + 1 < steps.length && p >= steps[shown + 1].at) show(++shown);
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
})();
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/partials/foot.php'; ?>
