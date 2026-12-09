<?php /** @var array $reports */ ?>
<div class="page-head">
  <div><h1>Analyses</h1><p>Each analysis is a snapshot. Run a new one every month or two to see your score move.</p></div>
  <a class="btn" href="/analyze"><?= icon('plus') ?>New analysis</a>
</div>

<?php if (!$reports): ?>
<section class="panel empty"><?= icon('report') ?><h2>No analyses yet</h2><p class="muted">Your first one takes a couple of minutes.</p><a class="btn" href="/analyze">Start analysis</a></section>
<?php else: ?>
<section class="panel table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Role</th><th>Readiness</th><th>GitHub</th><th>Profile</th><th>Plan</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($reports as $r): ?>
      <tr>
        <td class="nowrap"><a href="/reports/<?= (int) $r['id'] ?>"><?= e(nice_date($r['created_at'])) ?></a></td>
        <td><?= e($r['target_role']) ?></td>
        <td><?= $r['readiness_score'] !== null ? '<strong>' . (int) $r['readiness_score'] . '</strong>/100' : '—' ?></td>
        <td><?= $r['github_score'] !== null ? (int) $r['github_score'] : '—' ?></td>
        <td><?= $r['profile_score'] !== null ? (int) $r['profile_score'] : '—' ?></td>
        <td><?= (int) $r['months'] ?> mo</td>
        <td><?php $b = ['ready' => ['badge-good', 'Ready'], 'failed' => ['badge-high', 'Failed']][$r['status']] ?? ['badge-medium', 'Building']; ?><span class="badge <?= $b[0] ?>"><?= $b[1] ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
