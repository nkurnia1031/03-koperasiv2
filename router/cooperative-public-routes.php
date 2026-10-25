<?php

declare(strict_types=1);

/** Cooperative and public routes migrated from the legacy catalog in issue #29.
 * Member routes remain in member-routes.php and are joined by routes.php.
 *
 * @return list<array<string, mixed>>
 */
return array (
  0 =>
  array (
    'route' => 'AgendaSuratKeluar',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKeluarController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'view',
    'risk' => 'low',
  ),
  1 =>
  array (
    'route' => 'AgendaSuratKeluar-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKeluarController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'update',
    'risk' => 'low',
  ),
  2 =>
  array (
    'route' => 'AgendaSuratKeluar-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKeluarController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  3 =>
  array (
    'route' => 'AgendaSuratKeluar-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKeluarController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  4 =>
  array (
    'route' => 'AgendaSuratKeluarApi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKeluarController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'view',
    'risk' => 'low',
  ),
  5 =>
  array (
    'route' => 'AgendaSuratMasuk',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratMasukController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'view',
    'risk' => 'low',
  ),
  6 =>
  array (
    'route' => 'AgendaSuratMasuk-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratMasukController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'update',
    'risk' => 'low',
  ),
  7 =>
  array (
    'route' => 'AgendaSuratMasuk-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratMasukController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  8 =>
  array (
    'route' => 'AgendaSuratMasuk-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratMasukController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  9 =>
  array (
    'route' => 'AgendaSuratMasukApi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratMasukController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.correspondence.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'correspondence',
    'capability' => 'view',
    'risk' => 'low',
  ),
  10 =>
  array (
    'route' => 'AnjuranPejabatKoperasi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPejabatKoperasiController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  11 =>
  array (
    'route' => 'AnjuranPejabatKoperasi-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPejabatKoperasiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  12 =>
  array (
    'route' => 'AnjuranPejabatKoperasi-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPejabatKoperasiController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  13 =>
  array (
    'route' => 'AnjuranPejabatKoperasi-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPejabatKoperasiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  14 =>
  array (
    'route' => 'AnjuranPejabatKoperasi-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPejabatKoperasiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  15 =>
  array (
    'route' => 'AnjuranPejabatLain',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Coming',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  16 =>
  array (
    'route' => 'AnjuranPenjabatPemerintahLainnya',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPenjabatPemerintahLainnyaController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  17 =>
  array (
    'route' => 'AnjuranPenjabatPemerintahLainnya-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPenjabatPemerintahLainnyaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  18 =>
  array (
    'route' => 'AnjuranPenjabatPemerintahLainnya-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPenjabatPemerintahLainnyaController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  19 =>
  array (
    'route' => 'AnjuranPenjabatPemerintahLainnya-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPenjabatPemerintahLainnyaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  20 =>
  array (
    'route' => 'AnjuranPenjabatPemerintahLainnya-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\AnjuranPenjabatPemerintahLainnyaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  21 =>
  array (
    'route' => 'Beranda',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Anggota::Beranda',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.member.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'profile',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  22 =>
  array (
    'route' => 'BukuTamu',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\BukuTamuController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.guestbook.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'guestbook',
    'capability' => 'view',
    'risk' => 'low',
  ),
  23 =>
  array (
    'route' => 'BukuTamu-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\BukuTamuController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.guestbook.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'guestbook',
    'capability' => 'view',
    'risk' => 'low',
  ),
  24 =>
  array (
    'route' => 'BukuTamu-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\BukuTamuController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.guestbook.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'guestbook',
    'capability' => 'update',
    'risk' => 'low',
  ),
  25 =>
  array (
    'route' => 'BukuTamu-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\BukuTamuController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.guestbook.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'guestbook',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  26 =>
  array (
    'route' => 'BukuTamu-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\BukuTamuController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.guestbook.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'guestbook',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  27 =>
  array (
    'route' => 'CatatanKejadianPenting',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanKejadianPentingController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  28 =>
  array (
    'route' => 'CatatanKejadianPenting-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanKejadianPentingController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  29 =>
  array (
    'route' => 'CatatanKejadianPenting-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanKejadianPentingController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  30 =>
  array (
    'route' => 'CatatanKejadianPenting-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanKejadianPentingController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  31 =>
  array (
    'route' => 'CatatanKejadianPenting-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanKejadianPentingController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  32 =>
  array (
    'route' => 'CatatanPengawas',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanPengawasController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  33 =>
  array (
    'route' => 'CatatanPengawas-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  34 =>
  array (
    'route' => 'CatatanPengawas-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanPengawasController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  35 =>
  array (
    'route' => 'CatatanPengawas-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  36 =>
  array (
    'route' => 'CatatanPengawas-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\CatatanPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  37 =>
  array (
    'route' => 'Cetak-Kartu',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Anggota::CetakAll',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.member.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'members',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  38 =>
  array (
    'route' => 'Dashboard',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Dashboard',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.member_self.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'profile',
    'capability' => 'view',
    'risk' => 'low',
  ),
  39 =>
  array (
    'route' => 'ExitManajemen',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Coming',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  40 =>
  array (
    'route' => 'Highlights',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HighlightsController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.content.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'content',
    'capability' => 'view',
    'risk' => 'low',
  ),
  41 =>
  array (
    'route' => 'Highlights-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HighlightsController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.content.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'content',
    'capability' => 'view',
    'risk' => 'low',
  ),
  42 =>
  array (
    'route' => 'Highlights-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HighlightsController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.content.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'content',
    'capability' => 'update',
    'risk' => 'low',
  ),
  43 =>
  array (
    'route' => 'Highlights-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HighlightsController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.content.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'content',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  44 =>
  array (
    'route' => 'Highlights-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\HighlightsController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.content.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'content',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  45 =>
  array (
    'route' => 'Inventaris',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\InventarisController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.inventory.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'inventory',
    'capability' => 'view',
    'risk' => 'low',
  ),
  46 =>
  array (
    'route' => 'Inventaris-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\InventarisController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.inventory.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'inventory',
    'capability' => 'view',
    'risk' => 'low',
  ),
  47 =>
  array (
    'route' => 'Inventaris-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\InventarisController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.inventory.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'inventory',
    'capability' => 'update',
    'risk' => 'low',
  ),
  48 =>
  array (
    'route' => 'Inventaris-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\InventarisController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.inventory.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'inventory',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  49 =>
  array (
    'route' => 'Inventaris-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\InventarisController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.inventory.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'inventory',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  50 =>
  array (
    'route' => 'JadwalUmroh',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  51 =>
  array (
    'route' => 'JadwalUmroh-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  52 =>
  array (
    'route' => 'JadwalUmroh-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  53 =>
  array (
    'route' => 'JadwalUmroh-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  54 =>
  array (
    'route' => 'JadwalUmroh-ForceDelete',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::ForceDelete',
    'methods' =>
    array (
      0 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.schedule.hard_delete',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'delete',
    'risk' => 'critical',
  ),
  55 =>
  array (
    'route' => 'JadwalUmroh-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::Restore',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'restore',
    'risk' => 'medium',
  ),
  56 =>
  array (
    'route' => 'JadwalUmroh-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\JadwalUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  57 =>
  array (
    'route' => 'Laporan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Laporan',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.unclassified',
    'status' => 'blocked',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  58 =>
  array (
    'route' => 'Layout',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Layout',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.unclassified',
    'status' => 'blocked',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  59 =>
  array (
    'route' => 'Log',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\LogController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.audit.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'audit',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  60 =>
  array (
    'route' => 'Log-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\LogController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.audit.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'audit',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  61 =>
  array (
    'route' => 'Log-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\LogController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.audit.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'audit',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  62 =>
  array (
    'route' => 'Log-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\LogController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.audit.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'audit',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  63 =>
  array (
    'route' => 'Log-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\LogController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.audit.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'audit',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  64 =>
  array (
    'route' => 'Login',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Login',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  65 =>
  array (
    'route' => 'Logout',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Logout',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'redirect',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  66 =>
  array (
    'route' => 'Migration-Web',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Index',
    'methods' =>
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  67 =>
  array (
    'route' => 'Migration-Web-Backup',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Backup',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  68 =>
  array (
    'route' => 'Migration-Web-Backup-Download',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Download',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  69 =>
  array (
    'route' => 'Migration-Web-Debug',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Debug',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  70 =>
  array (
    'route' => 'Migration-Web-Import-Preview',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::PreviewSalaryProposal',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  71 =>
  array (
    'route' => 'Migration-Web-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Restore',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'restore',
    'risk' => 'critical',
  ),
  72 =>
  array (
    'route' => 'Migration-Web-Rollback',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Rollback',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'critical',
  ),
  73 =>
  array (
    'route' => 'Migration-Web-Run',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\MigrationWebController::Run',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.system.migration',
    'default_role_codes' => [],
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'update',
    'risk' => 'critical',
  ),
  74 =>
  array (
    'route' => 'NotulenRapatAnggota',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatAnggotaController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  75 =>
  array (
    'route' => 'NotulenRapatAnggota-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  76 =>
  array (
    'route' => 'NotulenRapatAnggota-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatAnggotaController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'update',
    'risk' => 'low',
  ),
  77 =>
  array (
    'route' => 'NotulenRapatAnggota-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  78 =>
  array (
    'route' => 'NotulenRapatAnggota-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  79 =>
  array (
    'route' => 'NotulenRapatPengawas',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengawasController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  80 =>
  array (
    'route' => 'NotulenRapatPengawas-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  81 =>
  array (
    'route' => 'NotulenRapatPengawas-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengawasController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'update',
    'risk' => 'low',
  ),
  82 =>
  array (
    'route' => 'NotulenRapatPengawas-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  83 =>
  array (
    'route' => 'NotulenRapatPengawas-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  84 =>
  array (
    'route' => 'NotulenRapatPengurus',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengurusController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  85 =>
  array (
    'route' => 'NotulenRapatPengurus-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  86 =>
  array (
    'route' => 'NotulenRapatPengurus-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengurusController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'update',
    'risk' => 'low',
  ),
  87 =>
  array (
    'route' => 'NotulenRapatPengurus-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  88 =>
  array (
    'route' => 'NotulenRapatPengurus-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\NotulenRapatPengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  89 =>
  array (
    'route' => 'OTPLogin',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::OTPLogin',
    'methods' =>
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  90 =>
  array (
    'route' => 'PaketUmroh',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  91 =>
  array (
    'route' => 'PaketUmroh-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  92 =>
  array (
    'route' => 'PaketUmroh-Brosur',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::Brosur',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.brochure.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  93 =>
  array (
    'route' => 'PaketUmroh-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  94 =>
  array (
    'route' => 'PaketUmroh-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  95 =>
  array (
    'route' => 'PaketUmroh-ForceDelete',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::ForceDelete',
    'methods' =>
    array (
      0 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.package.hard_delete',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'delete',
    'risk' => 'critical',
  ),
  96 =>
  array (
    'route' => 'PaketUmroh-Restore',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::Restore',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'restore',
    'risk' => 'medium',
  ),
  97 =>
  array (
    'route' => 'PaketUmroh-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PaketUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  98 =>
  array (
    'route' => 'Pegawai',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PegawaiController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.people.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'people',
    'capability' => 'view',
    'risk' => 'low',
  ),
  99 =>
  array (
    'route' => 'Pegawai-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PegawaiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.people.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'people',
    'capability' => 'view',
    'risk' => 'low',
  ),
  100 =>
  array (
    'route' => 'Pegawai-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PegawaiController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.people.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'people',
    'capability' => 'update',
    'risk' => 'low',
  ),
  101 =>
  array (
    'route' => 'Pegawai-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PegawaiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.people.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'people',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  102 =>
  array (
    'route' => 'Pegawai-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PegawaiController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.people.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'people',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  103 =>
  array (
    'route' => 'Pengaturan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Pengaturan',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.settings.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'settings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  104 =>
  array (
    'route' => 'Pengawas',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengawasController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  105 =>
  array (
    'route' => 'Pengawas-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  106 =>
  array (
    'route' => 'Pengawas-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengawasController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  107 =>
  array (
    'route' => 'Pengawas-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  108 =>
  array (
    'route' => 'Pengawas-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengawasController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  109 =>
  array (
    'route' => 'Pengurus',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengurusController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  110 =>
  array (
    'route' => 'Pengurus-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'view',
    'risk' => 'low',
  ),
  111 =>
  array (
    'route' => 'Pengurus-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengurusController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'update',
    'risk' => 'low',
  ),
  112 =>
  array (
    'route' => 'Pengurus-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  113 =>
  array (
    'route' => 'Pengurus-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\PengurusController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'governance',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  114 =>
  array (
    'route' => 'Profil',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Anggota::Profil',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.member.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'profile',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  115 =>
  array (
    'route' => 'Profil-Update',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Anggota::Profil',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.member.profile.update',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'profile',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  116 =>
  array (
    'route' => 'Proses-Upload',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Upload::ProsesUpload',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'redirect',
    'workspace' => 'cooperative',
    'permission' => 'coop.data_import.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_sekretaris'],
    'status' => 'migrated',
    'rollout_group' => 'upload',
    'capability' => 'create',
    'risk' => 'low',
  ),
  117 =>
  array (
    'route' => 'ProsesLogin',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::ProsesLogin',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'update',
    'risk' => 'low',
  ),
  118 =>
  array (
    'route' => 'Rapat',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Coming',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  119 =>
  array (
    'route' => 'RapatPengawas',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Coming',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  120 =>
  array (
    'route' => 'RapatPengurus',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::Coming',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.governance.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'meetings',
    'capability' => 'view',
    'risk' => 'low',
  ),
  121 =>
  array (
    'route' => 'ReSentOpt',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::ReSentOpt',
    'methods' =>
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  122 =>
  array (
    'route' => 'ResetPass',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::ResetPass',
    'methods' =>
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  123 =>
  array (
    'route' => 'SHU',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SHUController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.shu.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'shu',
    'capability' => 'view',
    'risk' => 'low',
  ),
  124 =>
  array (
    'route' => 'SHU-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SHUController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.shu.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'shu',
    'capability' => 'view',
    'risk' => 'low',
  ),
  125 =>
  array (
    'route' => 'SHU-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SHUController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.shu.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'shu',
    'capability' => 'update',
    'risk' => 'low',
  ),
  126 =>
  array (
    'route' => 'SHU-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SHUController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.shu.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'shu',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  127 =>
  array (
    'route' => 'SHU-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SHUController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.shu.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'shu',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  128 =>
  array (
    'route' => 'SaranAnggota',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SaranAnggotaController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.feedback.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'feedback',
    'capability' => 'view',
    'risk' => 'low',
  ),
  129 =>
  array (
    'route' => 'SaranAnggota-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SaranAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.feedback.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'feedback',
    'capability' => 'view',
    'risk' => 'low',
  ),
  130 =>
  array (
    'route' => 'SaranAnggota-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SaranAnggotaController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.feedback.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'feedback',
    'capability' => 'update',
    'risk' => 'low',
  ),
  131 =>
  array (
    'route' => 'SaranAnggota-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SaranAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.feedback.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'feedback',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  132 =>
  array (
    'route' => 'SaranAnggota-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SaranAnggotaController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.feedback.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'feedback',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  133 =>
  array (
    'route' => 'SearchBank',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::SearchBank',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  134 =>
  array (
    'route' => 'Sessions',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SessionsController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.session.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'session',
    'capability' => 'view',
    'risk' => 'low',
  ),
  135 =>
  array (
    'route' => 'Sessions-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SessionsController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.session.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'session',
    'capability' => 'view',
    'risk' => 'low',
  ),
  136 =>
  array (
    'route' => 'Sessions-Delete',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SessionsController::Delete',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.session.delete',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'session',
    'capability' => 'delete',
    'risk' => 'high',
  ),
  137 =>
  array (
    'route' => 'Simpanan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  138 =>
  array (
    'route' => 'Simpanan-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  139 =>
  array (
    'route' => 'Simpanan-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  140 =>
  array (
    'route' => 'Simpanan-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  141 =>
  array (
    'route' => 'Simpanan-HapusTahun',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::HapusTahun',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.hard_delete',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'delete',
    'risk' => 'high',
  ),
  142 =>
  array (
    'route' => 'Simpanan-MassAdd',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::MassAdd',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'create',
    'risk' => 'medium',
  ),
  143 =>
  array (
    'route' => 'Simpanan-MassDelete',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::MassDelete',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.hard_delete',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'delete',
    'risk' => 'high',
  ),
  144 =>
  array (
    'route' => 'Simpanan-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SimpananController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.savings.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'savings',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  145 =>
  array (
    'route' => 'SuratKuasaOnline',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'low',
  ),
  146 =>
  array (
    'route' => 'SuratKuasaOnline-AdminAudit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminAuditApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  147 =>
  array (
    'route' => 'SuratKuasaOnline-AdminCampaigns',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminCampaignsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  148 =>
  array (
    'route' => 'SuratKuasaOnline-AdminCampaigns-Write',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminCampaignsWrite',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'update',
    'risk' => 'high',
  ),
  149 =>
  array (
    'route' => 'SuratKuasaOnline-AdminMeetingTypes',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminMeetingTypesApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'low',
  ),
  150 =>
  array (
    'route' => 'SuratKuasaOnline-AdminMeetingTypes-Write',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminMeetingTypesWrite',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  151 =>
  array (
    'route' => 'SuratKuasaOnline-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'low',
  ),
  152 =>
  array (
    'route' => 'SuratKuasaOnline-CRUD',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::CRUD',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'PUT',
      2 => 'PATCH',
      3 => 'DELETE',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'update',
    'risk' => 'low',
  ),
  153 =>
  array (
    'route' => 'SuratKuasaOnline-Cetak',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  154 =>
  array (
    'route' => 'SuratKuasaOnline-HapusAll',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::HapusAll',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.delete',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'delete',
    'risk' => 'high',
  ),
  155 =>
  array (
    'route' => 'SuratKuasaOnline-MemberApprove',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::MemberApprove',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.approve',
    'default_role_codes' => ['cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  156 =>
  array (
    'route' => 'SuratKuasaOnline-MemberCampaigns',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::MemberCampaignsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  157 =>
  array (
    'route' => 'SuratKuasaOnline-MemberHistory',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::MemberHistoryApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.view',
    'default_role_codes' => ['cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  158 =>
  array (
    'route' => 'SuratKuasaOnline-XLSX',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'download',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.export',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'export',
    'risk' => 'medium',
  ),
  159 =>
  array (
    'route' => 'TabunganUmroh',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  160 =>
  array (
    'route' => 'TabunganUmroh-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  161 =>
  array (
    'route' => 'TabunganUmroh-Komit',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::Komit',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.member.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  162 =>
  array (
    'route' => 'TabunganUmroh-Progres',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::Progress',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  163 =>
  array (
    'route' => 'TabunganUmroh-Tiket',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::TiketStore',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.member.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  164 =>
  array (
    'route' => 'TabunganUmroh-Tiket-Approval',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::TiketApproval',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.member.approve',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'approve',
    'risk' => 'high',
  ),
  165 =>
  array (
    'route' => 'TabunganUmroh-Tiket-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::TiketDetail',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.member.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  166 =>
  array (
    'route' => 'TabunganUmroh-Tiket-Pesan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohController::TiketPesan',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.member.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_member', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  167 =>
  array (
    'route' => 'TabunganUmrohAdmin',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  168 =>
  array (
    'route' => 'TabunganUmrohAdmin-Api',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::indexApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  169 =>
  array (
    'route' => 'TabunganUmrohAdmin-Mutasi',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::MutasiApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.view',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  170 =>
  array (
    'route' => 'TabunganUmrohAdmin-Setoran',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::Setoran',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  171 =>
  array (
    'route' => 'TabunganUmrohAdmin-Status',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::Status',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'view',
    'risk' => 'medium',
  ),
  172 =>
  array (
    'route' => 'TabunganUmrohAdmin-Tiket',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::TiketList',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  173 =>
  array (
    'route' => 'TabunganUmrohAdmin-Tiket-Detail',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::TiketDetail',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  174 =>
  array (
    'route' => 'TabunganUmrohAdmin-Tiket-Pesan',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::TiketPesan',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  175 =>
  array (
    'route' => 'TabunganUmrohAdmin-Tiket-Proses',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\TabunganUmrohAdminController::TiketProses',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.umroh.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_bendahara_1', 'cooperative_bendahara_2', 'cooperative_ketua', 'cooperative_management', 'cooperative_pengawas', 'cooperative_sekretaris', 'cooperative_wakil_ketua'],
    'status' => 'migrated',
    'rollout_group' => 'umroh',
    'capability' => 'update',
    'risk' => 'medium',
  ),
  176 =>
  array (
    'route' => 'TokenReset',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Master::TokenReset',
    'methods' =>
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'response' => 'html',
    'workspace' => 'public',
    'permission' => 'auth: public',
    'status' => 'migrated',
    'rollout_group' => 'system',
    'capability' => 'view',
    'risk' => 'low',
  ),
  177 =>
  array (
    'route' => 'Upload-data',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\Upload::Index',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.data_import.manage',
    'default_role_codes' => ['cooperative_admin', 'cooperative_sekretaris'],
    'status' => 'migrated',
    'rollout_group' => 'upload',
    'capability' => 'view',
    'risk' => 'low',
  ),
  178 =>
  array (
    'route' => 'SuratKuasaOnline-AdminApprovals',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminApprovalsApi',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'view',
    'risk' => 'high',
  ),
  179 =>
  array (
    'route' => 'SuratKuasaOnline-AdminApprovalPrint',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminApprovalPrint',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'html',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'export',
    'risk' => 'high',
  ),
  180 =>
  array (
    'route' => 'SuratKuasaOnline-AdminApprovalRevoke',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminApprovalRevoke',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'response' => 'json',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'update',
    'risk' => 'high',
  ),
  181 =>
  array (
    'route' => 'SuratKuasaOnline-AdminApprovalPdf',
    'aliases' =>
    array (
    ),
    'handler' => 'app\\SuratKuasaOnlineController::AdminApprovalPdf',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'response' => 'file',
    'workspace' => 'cooperative',
    'permission' => 'coop.proxy.manage',
    'default_role_codes' => ['cooperative_admin'],
    'status' => 'migrated',
    'rollout_group' => 'proxy',
    'capability' => 'export',
    'risk' => 'high',
  ),
);
