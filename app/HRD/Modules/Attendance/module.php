<?php

return array (
  'name' => 'attendance',
  'workspace' => 'hrd',
  'navigation' =>
  array (
    0 =>
    array (
      'label' => 'Absensi',
      'route' => 'HRD-Absensi',
      'icon' => 'fa fa-user-clock',
      'audience' => 'employee',
      'order' => 25,
    ),
    1 =>
    array (
      'label' => 'Manajemen Absensi',
      'route' => 'HRD-Absensi-Management',
      'icon' => 'fa fa-clipboard-check',
      'order' => 20,
    ),
  ),
);
