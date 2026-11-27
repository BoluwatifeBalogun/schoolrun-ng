    </main>
    <p class="shell-foot">Database: <?= ['mysql' => 'MySQL', 'pgsql' => 'PostgreSQL'][DB::$driver] ?? 'SQLite (no database server connected)' ?></p>
  </div>
</div>
<?php require __DIR__ . '/../partials/foot.php'; ?>
