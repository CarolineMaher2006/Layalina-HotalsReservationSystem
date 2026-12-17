<?php $this->layout('dashboard', ['title' => 'Reservations', 'section' => auth_user()['role'] === 'SYSTEM_ADMIN' ? 'bookings' : 'bookings']); ?>
<?php $this->partial('filter_bar', ['statuses' => ['PENDING_PAYMENT', 'CONFIRMED', 'COMPLETED', 'EXPIRED', 'CANCELLED'], 'hotels' => $hotels]); ?>
<?php if (!$rows): ?><?php $this->partial('empty_state', ['icon' => 'fa-calendar-xmark', 'heading' => 'No reservations found', 'text' => 'Reservations for your hotels will appear here (read-only).']); ?>
<?php else: $this->partial('bookings_table', ['rows' => $rows]); $this->partial('pagination', ['page' => $page, 'perPage' => $perPage, 'total' => $total]); endif; ?>
