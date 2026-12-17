<?php $this->layout('dashboard', ['title' => 'Bookings', 'section' => 'bookings']); ?>
<?php $this->partial('filter_bar', ['statuses' => ['PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED', 'EXPIRED', 'CANCELLED']]); ?>
<?php if (!$rows): ?><?php $this->partial('empty_state', ['icon' => 'fa-calendar-xmark', 'heading' => 'No reservations found']); else: $this->partial('bookings_table', ['rows' => $rows]); $this->partial('pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total]); endif; ?>
