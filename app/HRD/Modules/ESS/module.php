<?php

return array (
  'name' => 'ess',
  'workspace' => 'hrd',
  'navigation' =>
  array (
    0 =>
    array (
      'label' => 'Beranda Saya',
      'route' => 'HRD-ESS',
      'icon' => 'fa fa-home',
      'audience' => 'employee',
      'order' => 2,
    ),
    1 =>
    array (
      'label' => 'Profil Saya',
      'route' => 'HRD-ESS-Profile',
      'icon' => 'fa fa-user-circle',
      'audience' => 'employee',
      'order' => 3,
    ),
    2 =>
    array (
      'label' => 'Unduhan Saya',
      'route' => 'HRD-ESS-Downloads',
      'icon' => 'fa fa-download',
      'audience' => 'employee',
      'order' => 4,
    ),
    3 =>
    array (
      'label' => 'Dokumen Karyawan',
      'route' => 'HRD-ESS-Documents-Admin',
      'icon' => 'fa fa-file-upload',
      'order' => 12,
    ),
  ),
);
