<?php

return array (
  'name' => 'payroll',
  'workspace' => 'hrd',
  'navigation' =>
  array (
    0 =>
    array (
      'label' => 'Payroll',
      'route' => 'HRD-Payroll',
      'icon' => 'fa fa-money-check-alt',
      'order' => 45,
    ),
    1 =>
    array (
      'label' => 'Komponen Gaji',
      'route' => 'HRD-Karyawan-Komponen-Gaji',
      'icon' => 'fa fa-sliders-h',
      'order' => 11,
    ),
    2 =>
    array (
      'label' => 'Riwayat Komponen Gaji',
      'route' => 'HRD-Payroll-Components',
      'icon' => 'fa fa-history',
      'order' => 12,
    ),
    3 =>
    array (
      'label' => 'Slip Gaji Saya',
      'route' => 'HRD-Payroll-My-Slips',
      'icon' => 'fa fa-file-invoice-dollar',
      'audience' => 'employee',
      'order' => 5,
    ),
    4 =>
    array (
      'label' => 'Aturan PPh21',
      'route' => 'HRD-Payroll-Tax-Rules',
      'icon' => 'fa fa-file-invoice-dollar',
      'order' => 13,
    ),
    5 =>
    array (
      'label' => 'Pembayaran Payroll',
      'route' => 'HRD-Payroll-Payments',
      'icon' => 'fa fa-money-check-alt',
      'order' => 46,
    ),
  ),
);
