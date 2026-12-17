<?php /** Read-only reservations table (shared by hotel admin + system admin). */ ?>
<div class="table-wrap"><table class="data">
  <thead><tr><th><?= e(t('Reference')) ?></th><th><?= e(t('Customer')) ?></th><th><?= e(t('Hotel / Room')) ?></th><th><?= e(t('Dates')) ?></th><th><?= e(t('Total')) ?></th><th><?= e(t('Payment')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): $st = ($b['status'] === 'PENDING_PAYMENT' && (int)$b['seconds_left'] === 0) ? 'EXPIRED' : $b['status']; ?>
    <tr>
      <td data-label="<?= e(t('Reference')) ?>"><strong><?= e($b['reference']) ?></strong><br><span class="muted small"><?= e(fmt_date($b['created_at'], 'd M, H:i')) ?></span></td>
      <td data-label="<?= e(t('Customer')) ?>"><?= e($b['customer_name']) ?><br><span class="muted small"><?= e($b['customer_email']) ?><?= $b['customer_phone'] ? ' · ' . e($b['customer_phone']) : '' ?></span></td>
      <td data-label="<?= e(t('Hotel / Room')) ?>"><?= e(loc($b, 'hotel_name')) ?><br><span class="muted small"><?= e(loc($b, 'room_name')) ?></span></td>
      <td data-label="<?= e(t('Dates')) ?>"><?= e(fmt_date($b['check_in'])) ?> → <?= e(fmt_date($b['check_out'])) ?><br><span class="muted small"><?= (int)$b['nights'] ?> <?= e(t('nights')) ?> · <?= (int)$b['guests'] ?> <?= e(t('guests')) ?></span></td>
      <td data-label="<?= e(t('Total')) ?>"><?= e(money($b['total_price'])) ?></td>
      <td data-label="<?= e(t('Payment')) ?>"><?php if ($b['payment_status']) { $this->partial('status_badge', ['status' => $b['payment_status']]); } else { echo '<span class="muted">—</span>'; } ?></td>
      <td data-label="<?= e(t('Status')) ?>"><?php $this->partial('status_badge', ['status' => $st]); ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
