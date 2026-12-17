<?php
/** Reusable form field: label + control + inline error. Re-populates from old() after a failed submit. */
$type = $type ?? 'text';
$value = old($name, $value ?? '');
$id = 'f_' . $name;
$err = has_error($name);
$attrs = $attrs ?? '';
?>
<div class="field <?= $err ? 'has-error' : '' ?> <?= e($class ?? '') ?>">
  <label for="<?= e($id) ?>"><?= e(t($label)) ?><?php if (!empty($required)): ?> <span class="req" aria-hidden="true">*</span><?php endif; ?></label>
  <?php if ($type === 'textarea'): ?>
    <textarea class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int)($rows ?? 4) ?>" <?= !empty($required) ? 'required' : '' ?> <?= $attrs ?>><?= e($value) ?></textarea>
  <?php elseif ($type === 'select'): ?>
    <select class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" <?= !empty($required) ? 'required' : '' ?> <?= $attrs ?>>
      <?php foreach ($options as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= (string)$ov === (string)$value ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
    </select>
  <?php else: ?>
    <input class="input" id="<?= e($id) ?>" type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= $type === 'password' ? '' : e($value) ?>" <?= !empty($required) ? 'required' : '' ?> <?= $attrs ?>>
  <?php endif; ?>
  <?php if (!empty($hint)): ?><p class="hint"><?= e(t($hint)) ?></p><?php endif; ?>
  <?= field_error($name) ?>
</div>
