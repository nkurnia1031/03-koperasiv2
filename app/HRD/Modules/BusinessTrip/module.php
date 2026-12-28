<?php

return array (
  'name' => 'business-trip',
  'workspace' => 'hrd',
  'navigation' =>
  array (
    0 =>
    array (
      'label' => 'Perjalanan Dinas',
      'route' => 'HRD-BusinessTrip',
      'icon' => 'fa fa-route',
      'audience' => 'employee',
      'order' => 36,
    ),
    1 =>
    array (
      'label' => 'Management Dinas & Settlement',
      'route' => 'HRD-BusinessTrip-Management',
      'icon' => 'fa fa-clipboard-check',
      'order' => 37,
    ),
    2 =>
    array (
      'label' => 'Pembayaran Reimbursement',
      'route' => 'HRD-BusinessTrip-Reimbursements',
      'icon' => 'fa fa-money-check-alt',
      'order' => 38,
    ),
  ),
);
