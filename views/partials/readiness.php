<?php /** @var int $base @var int $now @var int $target */ ?>
<div class="readiness" data-readiness data-base="<?= (int) $base ?>" data-now="<?= (int) $now ?>" data-target="<?= (int) $target ?>" role="img"
     aria-label="Job readiness <?= (int) $now ?> out of 100. Started at <?= (int) $base ?>, goal <?= (int) $target ?>.">
  <span class="mark" data-pos="<?= (int) $base ?>">Start <?= (int) $base ?></span>
  <div class="track"><div class="target" data-target-zone></div><div class="fill" data-fill></div></div>
  <span class="mark now" data-pos="<?= (int) $now ?>" data-now-label>Now <?= (int) $now ?></span>
  <span class="mark summit" data-pos="<?= (int) $target ?>">Goal <?= (int) $target ?></span>
</div>
