<?php
/** @var array $report @var array $inputs @var ?array $result @var ?array $path @var ?array $previous @var array $catalog @var string $today */
$gh = $inputs['github'] ?? null;
$pr = $inputs['profile'] ?? null;
$li = $inputs['linkedin'] ?? null;
$ps = $inputs['presence'] ?? null;
$legacy = !array_key_exists('presence', $inputs ?? []); // made before universal careers
$roleCfg = App\Services\Careers::get($report['target_role'], $inputs['field'] ?? null);
$areaLabels = ['linkedin' => 'LinkedIn', 'cv' => 'CV', 'portfolio' => 'Portfolio', 'github' => 'GitHub', 'online' => 'Online', 'networking' => 'Networking'];
$platformLabels = App\Services\WebLinks::PLATFORM_LABELS;
$sevBadge = ['high' => 'badge-high', 'medium' => 'badge-medium', 'low' => 'badge-low', 'good' => 'badge-good'];
$sevText = ['high' => 'Fix first', 'medium' => 'Improve', 'low' => 'Nice to have', 'good' => 'Strength'];
$labels = ['activity' => 'Activity', 'original_work' => 'Original work', 'documentation' => 'Documentation', 'presentation' => 'Presentation', 'relevance' => 'Role relevance'];
?>
<div class="page-head">
  <div>
    <h1><?= e($report['target_role']) ?> analysis</h1>
    <p><?= e(nice_date($report['created_at'])) ?>. <?= (int) $report['months'] ?>-month plan at <?= (int) $report['hours_per_week'] ?> h/week<?= $report['model'] ? '. Written by ' . e($report['model']) : '' ?>.</p>
  </div>
  <?php if ($report['status'] === 'ready'): ?>
  <div class="row no-print">
    <button class="btn btn-ghost" type="button" data-print><?= icon('print') ?>Save as PDF</button>
  </div>
  <?php endif; ?>
</div>

<?php if (in_array($report['status'], ['queued', 'building', 'outlined'], true)): ?>
<section class="panel building" data-build="<?= (int) $report['id'] ?>" aria-live="polite">
  <div class="pulse" aria-hidden="true"></div>
  <h2>Building your report</h2>
  <p class="muted" data-build-message><?= e($report['status_message']) ?></p>
  <div class="bar bar-lg"><span data-build-bar data-progress="<?= (int) round($report['progress_step'] / max(1, $report['progress_total']) * 100) ?>"></span></div>
  <p class="small muted">Step <span data-build-step><?= (int) $report['progress_step'] ?></span> of <span data-build-total><?= (int) $report['progress_total'] ?></span>. You can leave this page; it continues in the background.</p>
</section>

<?php elseif ($report['status'] === 'failed'): ?>
<section class="panel empty">
  <?= icon('alert') ?>
  <h2>This analysis didn't finish</h2>
  <p class="muted"><?= e($report['status_message']) ?></p>
  <div class="row row-center">
    <a class="btn" href="/analyze">Try again</a>
    <form method="post" action="/reports/<?= (int) $report['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Delete</button></form>
  </div>
</section>

<?php else:
$v = $result['verdict'];
$circ = 2 * M_PI * 52;
?>
<section class="panel">
  <div class="verdict">
    <div class="ring" role="img" aria-label="Readiness <?= (int) $v['readiness_score'] ?> out of 100">
      <svg viewBox="0 0 120 120"><circle class="bg" cx="60" cy="60" r="52"/><circle class="fg" cx="60" cy="60" r="52" stroke-dasharray="<?= round($circ, 2) ?>" stroke-dashoffset="<?= round($circ * (1 - $v['readiness_score'] / 100), 2) ?>"/></svg>
      <div class="ring-value"><strong><?= (int) $v['readiness_score'] ?></strong><span>of 100</span></div>
    </div>
    <div class="verdict-text">
      <span class="badge <?= $v['readiness_score'] >= 60 ? 'badge-good' : ($v['readiness_score'] >= 35 ? 'badge-medium' : 'badge-high') ?>"><?= e($v['level']) ?></span>
      <h2><?= e($v['headline']) ?></h2>
      <p class="muted"><?= e($v['summary']) ?></p>
      <?php if ($previous): $diff = (int) $v['readiness_score'] - (int) $previous['readiness_score']; ?>
        <p class="small"><strong><?= $diff >= 0 ? '+' . $diff : $diff ?></strong> since your analysis on <?= e(nice_date($previous['created_at'])) ?>.</p>
      <?php endif; ?>
    </div>
  </div>
  <?= App\Core\View::partial('partials/readiness', ['base' => $v['readiness_score'], 'now' => $v['readiness_score'], 'target' => $v['projected_score']]) ?>
  <p class="small muted">If you complete this plan, your expected readiness is about <strong><?= (int) $v['projected_score'] ?>/100</strong>.</p>

  <?php if (!$path): ?>
  <form method="post" action="/reports/<?= (int) $report['id'] ?>/start" class="panel-flat no-print">
    <?= csrf_field() ?>
    <div class="row">
      <div class="field">
        <label for="start_date">Start the plan on</label>
        <input class="input" id="start_date" name="start_date" type="date" value="<?= e($today) ?>" min="<?= e($today) ?>">
      </div>
      <button class="btn" type="submit"><?= icon('route') ?>Start learning path</button>
    </div>
    <p class="hint">Adds every task below to your task manager with due dates. You can edit, re-date, add or delete anything afterwards.</p>
  </form>
  <?php else: ?>
  <p class="no-print"><a class="btn" href="/paths/<?= (int) $path['id'] ?>"><?= icon('route') ?>Open your learning path</a></p>
  <?php endif; ?>
</section>

<div class="score-split">
  <?php $docPanels = $legacy ? [['LinkedIn / CV', 'linkedin', $pr]] : [['CV', 'file', $pr], ['LinkedIn', 'linkedin', $li]]; ?>
  <?php foreach ($docPanels as [$title, $ico, $d]): ?>
  <section class="panel">
    <div class="panel-head"><h2 class="row"><?= icon($ico) ?><?= e($title) ?></h2><?php if ($d && $d['provided']): ?><strong><?= (int) $d['score'] ?>/100</strong><?php endif; ?></div>
    <?php if ($d && $d['provided']): ?>
      <p class="small muted">Sections found: <?= e(implode(', ', $d['sections']) ?: 'none') ?>.</p>
      <p class="small"><strong>Skills mentioned:</strong> <?= e(implode(', ', $d['matched_skills']) ?: 'none of the core skills') ?></p>
      <p class="small"><strong>Missing:</strong> <?= e(implode(', ', $d['missing_skills'])) ?></p>
    <?php else: ?><p class="muted">Not included in this analysis.</p><?php endif; ?>
  </section>
  <?php endforeach; ?>
  <?php if (!$legacy): ?>
  <section class="panel">
    <div class="panel-head"><h2 class="row"><?= icon('globe') ?>Online presence</h2><?php if ($ps && $ps['provided']): ?><strong><?= (int) $ps['score'] ?>/100</strong><?php endif; ?></div>
    <?php if ($ps && $ps['provided']): ?>
      <p class="small"><strong>Found on:</strong> <?= e(implode(', ', array_map(static fn ($p) => $platformLabels[$p] ?? $p, $ps['platforms']))) ?></p>
      <?php foreach ($ps['pages'] as $pg): ?>
        <p class="small muted"><?= $pg['ok'] ? icon('check', 'icon icon-xs') : icon('alert', 'icon icon-xs') ?>
          <a href="<?= e($pg['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(App\Services\WebLinks::host($pg['url'])) ?></a><?= $pg['ok'] ? ($pg['title'] !== '' ? ': ' . e(mb_substr($pg['title'], 0, 70)) : '') : ': could not be read' ?></p>
      <?php endforeach; ?>
      <p class="small muted">Employers in <?= e(mb_strtolower($roleCfg['field_label'])) ?> usually look at: <?= e(implode(', ', array_map(static fn ($p) => $platformLabels[$p] ?? $p, array_slice($roleCfg['presence'], 0, 3)))) ?>.</p>
    <?php else: ?><p class="muted">No portfolio or profile links were included.</p><?php endif; ?>
  </section>
  <?php endif; ?>
  <?php if ($gh || $legacy || $roleCfg['github']): ?>
  <section class="panel">
    <div class="panel-head"><h2 class="row"><?= icon('github') ?>GitHub</h2><?php if ($gh): ?><strong><?= (int) $gh['score'] ?>/100</strong><?php endif; ?></div>
    <?php if ($gh): ?>
      <p class="small muted"><a href="<?= e($gh['profile_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($gh['username']) ?></a>: <?= (int) $gh['original_repos'] ?> original repos, <?= (int) $gh['active_days_90'] ?> active days in 90.</p>
      <?php foreach ($gh['breakdown'] as $k => [$got, $max]): ?>
        <div class="bar-label"><span><?= e($labels[$k] ?? $k) ?></span><span><?= (int) $got ?>/<?= (int) $max ?></span></div>
        <div class="bar"><span data-progress="<?= (int) round($got / $max * 100) ?>"></span></div>
      <?php endforeach; ?>
    <?php else: ?><p class="muted">Not included in this analysis.</p><?php endif; ?>
  </section>
  <?php endif; ?>
</div>

<div class="grid grid-2">
  <section class="panel">
    <h2>Skill gaps</h2>
    <ul class="list-clean">
      <?php foreach ($result['skill_gaps'] as $g): ?>
        <li class="finding"><span class="badge <?= $sevBadge[$g['priority']] ?>"><?= e(ucfirst($g['priority'])) ?></span><div><strong><?= e($g['skill']) ?></strong><div class="small muted"><?= e($g['why']) ?></div></div></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel">
    <h2>Strengths</h2>
    <ul class="list-clean">
      <?php foreach ($result['strengths'] as $s): ?><li class="finding"><?= icon('check') ?><span><?= e($s) ?></span></li><?php endforeach; ?>
    </ul>
  </section>
</div>

<?php if (!empty($result['quick_wins'])): ?>
<section class="panel">
  <h2>Quick wins for this week</h2>
  <p class="small muted">Small things, under 30 minutes each, that make you look more professional straight away.</p>
  <ul class="checklist">
    <?php foreach ($result['quick_wins'] as $w): ?><li><?= icon('check') ?><span><?= e($w) ?></span></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="panel">
  <h2>Fix your profiles</h2>
  <ul class="list-clean">
    <?php
    $findings = [];
    foreach ([$gh, $pr, $li, $ps] as $src) {
        foreach ($src['findings'] ?? [] as $f) {
            if (($f['severity'] !== 'good' || $src === $gh) && !in_array($f['text'], array_column($findings, 'text'), true)) {
                $findings[] = $f;
            }
        }
    }
    $order = ['high' => 0, 'medium' => 1, 'low' => 2, 'good' => 3];
    usort($findings, static fn ($a, $b) => $order[$a['severity']] <=> $order[$b['severity']]);
    ?>
    <?php foreach ($findings as $f): ?>
      <li class="finding"><span class="badge <?= $sevBadge[$f['severity']] ?>"><?= $sevText[$f['severity']] ?></span><span><?= e($f['text']) ?></span></li>
    <?php endforeach; ?>
    <?php foreach ($result['profile_actions'] as $a): ?>
      <li class="finding"><span class="badge"><?= e($areaLabels[$a['area']] ?? ucfirst($a['area'])) ?></span><span><?= e($a['action']) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if (!empty($result['visibility_plan'])): ?>
<section class="panel">
  <h2 class="row"><?= icon('megaphone') ?>Get noticed: how to market yourself</h2>
  <p class="small muted">Learning is half the job. These keep your work in front of the people who hire. Matching tasks are in your weekly plan.</p>
  <div class="vis-plan">
    <?php foreach ($result['visibility_plan'] as $vp): ?>
      <div class="vis-item"><strong><?= e($vp['channel']) ?></strong><span><?= e($vp['action']) ?></span><?php if ($vp['cadence'] !== ''): ?><span class="cadence small muted"><?= icon('clock', 'icon icon-xs') ?> <?= e($vp['cadence']) ?></span><?php endif; ?></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="grid grid-2">
  <section class="panel">
    <h2>Projects that prove your skills</h2>
    <ul class="list-clean">
      <?php foreach ($result['project_ideas'] as $p): ?>
        <li><div class="row spread"><strong><?= e($p['title']) ?></strong><span class="badge"><?= e($p['difficulty']) ?></span></div>
          <p class="small muted"><?= e($p['description']) ?></p>
          <?php if ($p['skills']): ?><div class="small">Shows: <?= e(implode(', ', $p['skills'])) ?></div><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel">
    <h2>Interview prep</h2>
    <ul class="list-clean">
      <?php foreach ($result['interview_prep'] as $i): ?><li><?= e($i) ?></li><?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Your <?= count($result['roadmap']) ?>-month roadmap</h2><span class="small muted">Free resources only</span></div>
  <?php foreach ($result['roadmap'] as $mi => $m): ?>
    <div class="month-preview">
      <h3>Month <?= $mi + 1 ?>: <?= e($m['title']) ?></h3>
      <p class="small muted"><?= e($m['goal']) ?></p>
      <?php foreach ($m['weeks'] as $wi => $w): ?>
        <details class="unit">
          <summary><span><span class="unit-title">Week <?= $wi + 1 ?>: <?= e($w['title']) ?></span><br><span class="unit-meta"><?= e($w['focus']) ?></span></span>
            <span class="unit-meta"><?= count($w['tasks']) ?> tasks, <?= e((string) array_sum(array_column($w['tasks'], 'hours'))) ?> h</span></summary>
          <div class="unit-body">
            <?php foreach ($w['tasks'] as $t): ?>
              <div class="task"><span class="badge badge-type" data-type="<?= e($t['type']) ?>"><?= e($t['type']) ?></span>
                <div><div class="task-title"><?= e($t['title']) ?></div><p class="task-desc"><?= e($t['description']) ?></p>
                  <div class="resources">
                    <?php foreach ($t['resources'] as $slug): if (!isset($catalog[$slug])) { continue; } $r = $catalog[$slug]; ?>
                      <a class="res" href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external') ?><span><?= e($r['title']) ?></span></a>
                    <?php endforeach; ?>
                    <?php foreach ($t['links'] ?? [] as $l): ?>
                      <a class="res" href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($l['provider']) ?>"><?= icon('external') ?><span><?= e($l['title']) ?></span></a>
                    <?php endforeach; ?>
                    <?php if (!$t['resources'] && empty($t['links']) && $t['search'] && !in_array($t['type'], ['share', 'network', 'setup', 'apply'], true)): foreach (array_slice(App\Services\ResourceCatalog::searchLinks($t['search']), 0, 1) as $l): ?>
                      <a class="res res-search" href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('search') ?><span><?= e($l['title']) ?></span></a>
                    <?php endforeach; endif; ?>
                  </div></div>
                <span class="small muted nowrap"><?= e((string) $t['hours']) ?> h</span></div>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</section>

<p class="small muted">This report is guidance from an AI model plus rule-based checks, not a hiring decision. Scores compare you with typical entry-level expectations for the role.</p>
<form method="post" action="/reports/<?= (int) $report['id'] ?>/delete" class="no-print" data-confirm="Delete this analysis? Learning paths you started from it are kept.">
  <?= csrf_field() ?><button class="link-btn small" type="submit">Delete this analysis</button>
</form>
<?php endif; ?>
