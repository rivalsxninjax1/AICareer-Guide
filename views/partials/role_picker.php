<?php
/**
 * Grouped role dropdown with "Other: type your own".
 * @var array $groups  Careers::grouped()
 * @var array $fields  Careers::FIELDS
 * @var string $role   current role
 * @var string $field  current field
 * @var bool $required
 */
$listed = false;
foreach ($groups as $g) {
    if (in_array($role, $g['roles'], true)) {
        $listed = true;
    }
}
$isOther = $role !== '' && !$listed;
$required = $required ?? false;
?>
<div class="field">
  <label for="target_role">Role you're aiming for</label>
  <select class="input" id="target_role" name="target_role" data-role-select="custom-role-box"<?= $required ? ' required' : '' ?>>
    <option value="">Choose a role…</option>
    <?php foreach ($groups as $key => $g): if (!$g['roles']) { continue; } ?>
      <optgroup label="<?= e($g['label']) ?>">
        <?php foreach ($g['roles'] as $r): ?><option<?= $role === $r ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
      </optgroup>
    <?php endforeach; ?>
    <option value="__other"<?= $isOther ? ' selected' : '' ?>>Other: type your own role…</option>
  </select>
</div>
<div class="input-row" id="custom-role-box"<?= $isOther ? '' : ' hidden' ?>>
  <div class="field">
    <label for="custom_role">Your target role</label>
    <input class="input" id="custom_role" name="custom_role" maxlength="80" placeholder="e.g. Chartered Accountant" value="<?= e($isOther ? $role : '') ?>">
  </div>
  <div class="field">
    <label for="career_field">Field</label>
    <select class="input" id="career_field" name="career_field">
      <option value="">Choose…</option>
      <?php foreach ($fields as $k => $f): ?><option value="<?= e($k) ?>"<?= $field === $k ? ' selected' : '' ?>><?= e($f['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
</div>
