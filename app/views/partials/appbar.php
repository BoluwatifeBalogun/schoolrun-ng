<?php /** simple top bar for parents and drivers */ ?>
<header class="appbar">
  <a class="brand brand-light" href="<?= url(home_for($u)) ?>"><span class="brand-mark" aria-hidden="true"></span>SchoolRun<b>NG</b></a>
  <span class="appbar-who"><?= e($barNote ?? '') ?></span>
  <span class="conn" title="Connection to the server"><i></i><span class="conn-on">Live</span><span class="conn-off">Reconnecting</span></span>
  <a class="btn btn-sm btn-onink" href="<?= url('logout') ?>">Sign out</a>
</header>
