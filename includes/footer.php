  </main>
</div>
</div>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
<?php if (!empty($useCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= url('assets/js/main.js') ?>"></script>
<?php foreach (($scripts ?? []) as $s): ?>
<script src="<?= url('assets/js/' . $s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
