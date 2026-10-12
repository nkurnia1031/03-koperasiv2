<?php

declare(strict_types=1);

/**
 * Read-only route and permission audit for plan 16A.
 *
 * This script deliberately does not change Link.php, index.php, or runtime
 * authorization. It compiles the current legacy and HRD registries and emits
 * a reproducible catalog for the next RBAC stages.
 */

$root = dirname(__DIR__, 3);

require $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

$route = [];
require $root . DIRECTORY_SEPARATOR . 'Link.php';
$legacyRoutes = $route;

$hrdRoutes = (new app\HRD\Kernel\HrdBootstrap())->register($legacyRoutes);
$manifests = (new app\HRD\Kernel\ModuleRegistry())->all();

$publicRoutes = [
    'BerhasilDaftar',
    'OTPLogin',
    'ReSentOpt',
    'SearchBank',
    'Login',
    'ProsesLogin',
    'Daftar',
    'ResetPass',
    'TokenReset',
    'Logout',
];
$GLOBALS['publicRoutes'] = $publicRoutes;

$domainNames = [
    'system' => 'system',
    'session' => 'session',
    'shu' => 'shu',
    'savings' => 'savings',
    'umroh' => 'umroh',
    'proxy' => 'proxy',
    'correspondence' => 'correspondence',
    'governance' => 'governance',
    'inventory' => 'inventory',
    'guestbook' => 'guestbook',
    'feedback' => 'feedback',
    'content' => 'content',
    'people' => 'people',
    'member' => 'member',
    'data_import' => 'data-import',
    'audit' => 'audit',
    'member_self' => 'member-self',
    'settings' => 'settings',
];

/** @return array{domain:string,label:string} */
function classifyLegacyDomain(string $route, array $definition): array
{
    $value = strtolower($route . ' ' . (string) ($definition['class'] ?? ''));

    $rules = [
        ['audit', '/(^|[-\s])log($|[-\s])/'],
        ['system', '/migration|system|setting/'],
        ['session', '/session/'],
        ['shu', '/shu/'],
        ['savings', '/simpanan/'],
        ['umroh', '/tabunganumroh|paketumroh|jadwalumroh/'],
        ['proxy', '/suratkuasa/'],
        ['correspondence', '/suratmasuk|suratkeluar/'],
        ['governance', '/pengurus|pengawas|rapat|notulen|anjuran|catatankejadian|catatanpengawas/'],
        ['inventory', '/inventaris/'],
        ['guestbook', '/bukutamu/'],
        ['feedback', '/sarananggota/'],
        ['content', '/highlight/'],
        ['people', '/pegawai/'],
        ['member', '/master-anggota|anggota/'],
        ['data_import', '/upload/'],
        ['member_self', '/profil|beranda|dashboard/'],
        ['settings', '/pengaturan/'],
    ];

    foreach ($rules as [$domain, $pattern]) {
        if (preg_match($pattern, $value) === 1) {
            return ['domain' => $domain, 'label' => $domain];
        }
    }

    return ['domain' => 'system', 'label' => 'system'];
}

function normalizeResponse(string $route, string $response = ''): string
{
    if ($response === 'file') {
        return 'download';
    }
    if (in_array($route, [
        'TabunganUmroh-Tiket',
        'TabunganUmroh-Tiket-Approval',
        'TabunganUmroh-Tiket-Detail',
        'TabunganUmroh-Tiket-Pesan',
        'TabunganUmrohAdmin-Tiket',
        'TabunganUmrohAdmin-Tiket-Detail',
        'TabunganUmrohAdmin-Tiket-Pesan',
        'TabunganUmrohAdmin-Tiket-Proses',
        'TabunganUmrohAdmin-Setoran',
        'TabunganUmrohAdmin-Status',
    ], true)) {
        return 'json';
    }
    if ($response !== '') {
        return $response;
    }
    if (preg_match('/api/i', $route) === 1) {
        return 'json';
    }
    if (preg_match('/xlsx|export|cetak|kartu|brosur|pdf|print/i', $route) === 1) {
        return 'download';
    }
    if ($route === 'Logout') {
        return 'redirect';
    }
    // Upload-data renders the import form. The mutation lives on the
    // separate Proses-Upload route and must not make the page look like JSON.
    if ($route === 'Upload-data') {
        return 'html';
    }
    if ($route === 'Proses-Upload') {
        return 'redirect';
    }
    if (preg_match('/mass.?add/i', $route) === 1) {
        return 'json';
    }
    if (preg_match('/crud|delete|hapus|restore|force|upload|proses|verify|verifikasi|approve|komit|tiket|update|save|submit|cancel|order|limit|run/i', $route) === 1) {
        return 'json';
    }

    return 'html';
}

/** @return array{capability:string,actions:list<string>} */
function classifyCapability(string $route, string $response): array
{
    if (in_array($route, ['HRD-Payroll-Recalculate', 'HRD-Payroll-Zero-Confirm'], true)) {
        return ['capability' => 'update', 'actions' => ['update']];
    }
    if ($route === 'Upload-data') {
        return ['capability' => 'view', 'actions' => ['view']];
    }
    if (preg_match('/force.?delete|hard.?delete|hapus.?permanen/i', $route) === 1) {
        return ['capability' => 'delete', 'actions' => ['delete', 'hard-delete']];
    }
    if (preg_match('/restore|pulihkan/i', $route) === 1) {
        return ['capability' => 'restore', 'actions' => ['restore']];
    }
    if (preg_match('/approve|approval|verifikasi|verify|decide|setuju/i', $route) === 1) {
        return ['capability' => 'approve', 'actions' => ['approve']];
    }
    if (preg_match('/delete|hapus|mass.?delete/i', $route) === 1) {
        return ['capability' => 'delete', 'actions' => ['delete']];
    }
    if ($response === 'download' || preg_match('/export|xlsx|cetak|kartu|brosur|pdf|print/i', $route) === 1) {
        return ['capability' => 'export', 'actions' => ['export']];
    }
    if (preg_match('/crud/i', $route) === 1) {
        return ['capability' => 'update', 'actions' => ['create', 'update', 'delete']];
    }
    if (preg_match('/upload|mass.?add|create|tambah/i', $route) === 1) {
        return ['capability' => 'create', 'actions' => ['create']];
    }
    if (preg_match('/proses|komit|tiket|update|save|submit|cancel|order|limit|run|activate|nonaktif/i', $route) === 1) {
        return ['capability' => 'update', 'actions' => ['update']];
    }

    return ['capability' => 'view', 'actions' => ['view']];
}

function riskFor(string $route, string $capability, string $domain, bool $blocked = false): string
{
    if ($blocked || preg_match('/migration|force.?delete|hard.?delete|hapus.?permanen/i', $route) === 1) {
        return 'critical';
    }
    if (in_array($route, ['HRD-Payroll-Recalculate', 'HRD-Payroll-Zero-Confirm'], true)) {
        return 'high';
    }
    if (in_array($capability, ['delete', 'approve'], true)) {
        return 'high';
    }
    if ($capability === 'export' || in_array($domain, ['savings', 'umroh', 'audit', 'member'], true)) {
        return 'medium';
    }

    return 'low';
}

/** @return list<string> */
function inferMethods(string $route, string $capability): array
{
    if ($route === 'Upload-data') {
        return ['GET'];
    }
    if (in_array($route, ['TabunganUmrohAdmin-Setoran', 'TabunganUmrohAdmin-Status'], true)) {
        return ['POST'];
    }
    if ($route === 'Logout' || $capability === 'view' || $capability === 'export') {
        return ['GET'];
    }
    if (in_array($route, [
        'TabunganUmroh-Tiket',
        'TabunganUmroh-Tiket-Detail',
        'TabunganUmroh-Tiket-Pesan',
        'TabunganUmrohAdmin-Tiket',
        'TabunganUmrohAdmin-Tiket-Detail',
        'TabunganUmrohAdmin-Tiket-Pesan',
    ], true)) {
        return ['GET'];
    }
    if (preg_match('/crud/i', $route) === 1) {
        return ['POST', 'PUT', 'PATCH', 'DELETE'];
    }

    return ['POST'];
}

/** @return list<string> */
function scanLegacyMenus(string $root, string $route): array
{
    $matches = [];
    $files = glob($root . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'Layout' . DIRECTORY_SEPARATOR . 'sidebar' . DIRECTORY_SEPARATOR . '*.blade.php') ?: [];
    foreach ($files as $file) {
        $contents = file_get_contents($file);
        if ($contents !== false && strpos($contents, $route) !== false) {
            $matches[] = basename($file);
        }
    }

    return $matches;
}

/** @return array{permission:string,blocked:bool,note:string} */
function legacyPermission(string $route, array $definition, string $domain, string $capability): array
{
    $access = $definition['akses'] ?? null;
    if ($access === null) {
        if (in_array($route, $GLOBALS['publicRoutes'], true)) {
            return ['permission' => 'auth: public', 'blocked' => false, 'note' => 'Public route legacy; review rate-limit and CSRF policy.'];
        }

        return ['permission' => 'coop.' . $domain . '.unclassified', 'blocked' => true, 'note' => 'akses=null tetapi bukan route publik yang diizinkan; blokir sampai 16B.'];
    }
    if (is_array($access) && $access === []) {
        return ['permission' => 'coop.' . $domain . '.unclassified', 'blocked' => true, 'note' => 'akses kosong; tidak ada role legacy yang dapat lolos.'];
    }

    if (preg_match('/paketumroh.*force.?delete/i', $route) === 1) {
        return ['permission' => 'coop.umroh.package.hard_delete', 'blocked' => false, 'note' => 'Hard delete paket harus khusus Admin, setelah hitung seluruh relasi dan tanpa menghapus data keuangan.'];
    }
    if (preg_match('/jadwalumroh.*force.?delete/i', $route) === 1) {
        return ['permission' => 'coop.umroh.schedule.hard_delete', 'blocked' => false, 'note' => 'Hard delete jadwal harus khusus Admin, setelah hitung tabungan/tiket/mutasi dan tanpa cascade delete.'];
    }
    if (preg_match('/migration-web/i', $route) === 1) {
        return ['permission' => 'coop.system.migration', 'blocked' => false, 'note' => 'Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor.'];
    }

    // The HTML log route is named exactly `Log`; keep it in the audit scope
    // even when a legacy registry merge supplies a generic system definition.
    if ($route === 'Log') {
        return ['permission' => 'coop.audit.view', 'blocked' => false, 'note' => 'Audit log read-only; migrasikan ke permission audit pada 16E.'];
    }
    if ($route === 'Upload-data') {
        return ['permission' => 'coop.data_import.manage', 'blocked' => false, 'note' => 'Halaman import data dibatasi ke permission pengelolaan import; file diproses melalui route POST terpisah.'];
    }
    if ($route === 'Proses-Upload') {
        return ['permission' => 'coop.data_import.manage', 'blocked' => false, 'note' => 'Import data adalah mutasi; wajib CSRF, validasi file, dan audit actor.'];
    }

    $umrohMemberView = [
        'TabunganUmroh-Tiket-Detail',
        'TabunganUmroh-Tiket-Pesan',
    ];
    $umrohMemberManage = [
        'TabunganUmroh-Komit',
        'TabunganUmroh-Tiket',
    ];
    if (in_array($route, $umrohMemberView, true)) {
        return ['permission' => 'coop.umroh.member.view', 'blocked' => false, 'note' => 'Route self-service Umroh hanya membaca data akun sendiri.'];
    }
    if (in_array($route, $umrohMemberManage, true)) {
        return ['permission' => 'coop.umroh.member.manage', 'blocked' => false, 'note' => 'Route self-service Umroh mengubah pengajuan akun sendiri.'];
    }
    if ($route === 'TabunganUmroh-Tiket-Approval') {
        return ['permission' => 'coop.umroh.member.approve', 'blocked' => false, 'note' => 'Persetujuan proposal Umroh akun sendiri memakai permission khusus.'];
    }
    if ($route === 'PaketUmroh-Brosur') {
        return ['permission' => 'coop.umroh.brochure.view', 'blocked' => false, 'note' => 'Brosur paket Umroh adalah resource transaksi anggota.'];
    }
    if (in_array($route, ['TabunganUmrohAdmin-Setoran', 'TabunganUmrohAdmin-Status'], true)) {
        return ['permission' => 'coop.umroh.manage', 'blocked' => false, 'note' => 'Operasi admin Tabungan Umroh mengubah status/setoran.'];
    }

    $action = match ($capability) {
        'export' => 'export',
        'delete' => 'delete',
        'approve' => 'approve',
        'create', 'update' => 'manage',
        default => 'view',
    };
    $note = 'Legacy akses array; migrasikan ke permission code pada 16B-16E.';

    return ['permission' => 'coop.' . $domain . '.' . $action, 'blocked' => false, 'note' => $note];
}

/** @return array<string, string> */
function hrdNavigationMap(array $manifests): array
{
    $map = [];
    foreach ($manifests as $manifest) {
        foreach ($manifest['navigation'] as $item) {
            $map[$item['route']] = $manifest['name'] . ': ' . $item['label'];
        }
    }

    return $map;
}

function rolloutGroupForRoute(string $route, string $domain): ?string
{
    if (in_array($route, ['Dashboard', 'Beranda', 'Profil', 'Profil-Update'], true)) {
        return 'profile';
    }
    if (str_contains(strtolower($route), 'session')) {
        return 'session';
    }
    if (preg_match('/rapat|notulen/i', $route) === 1) {
        return 'meetings';
    }

    return match ($domain) {
        'member_self' => 'profile',
        'session' => 'session',
        'member' => 'members',
        'governance' => 'governance',
        'people' => 'people',
        'savings' => 'savings',
        'shu' => 'shu',
        'umroh' => 'umroh',
        'correspondence' => 'correspondence',
        'proxy' => 'proxy',
        'audit' => 'audit',
        'data_import' => 'upload',
        'system', 'guestbook', 'feedback', 'content', 'inventory', 'settings' => $domain,
        default => null,
    };
}

$navigationMap = hrdNavigationMap($manifests);
$rows = [];

foreach ($hrdRoutes as $route => $definition) {
    $isHrd = isset($definition['_hrd']) && is_array($definition['_hrd']);
    if ($isHrd) {
        $meta = $definition['_hrd'];
        $response = normalizeResponse($route, (string) ($meta['response'] ?? ''));
        $classified = classifyCapability($route, $response);
        $permission = (string) ($meta['permission'] ?? 'hrd.unclassified');
        $risk = riskFor($route, $classified['capability'], 'hrd');
        $rows[] = [
            'route' => $route,
            'aliases' => [],
            'controller' => (string) ($definition['class'] ?? ''),
            'handler' => (string) ($definition['@'] ?? ''),
            'methods' => array_values($meta['methods'] ?? []),
            'response' => $response,
            'workspace' => (string) ($meta['workspace'] ?? 'hrd'),
            'permission' => $permission,
            'capability' => $classified['capability'],
            'actions' => $classified['actions'],
            'risk' => $risk,
            'menu' => isset($navigationMap[$route]) ? [$navigationMap[$route]] : [],
            'status' => 'migrated',
            'rollout_group' => null,
            'source' => 'app/HRD/Modules/*/module.php',
            'legacy_roles' => [],
            'notes' => $response === 'download' && ($meta['response'] ?? '') === 'file'
                ? 'Manifest response=file dinormalisasi menjadi download untuk katalog.'
                : 'Manifest HRD tervalidasi oleh ModuleRegistry.',
        ];
        continue;
    }

    $routeDefinition = $legacyRoutes[$route] ?? $definition;
    $classifiedDomain = classifyLegacyDomain($route, $routeDefinition);
    $response = normalizeResponse($route);
    $classified = classifyCapability($route, $response);
    $permissionData = legacyPermission($route, $routeDefinition, $classifiedDomain['domain'], $classified['capability']);
    $methods = inferMethods($route, $classified['capability']);
    $access = $routeDefinition['akses'] ?? null;
    $legacyRoles = is_array($access) ? array_values(array_map('strval', $access)) : [];
    $menu = scanLegacyMenus($root, $route);
    $notes = $permissionData['note'];
    if ($menu === []) {
        $notes .= ' Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.';
    }
    if ($routeDefinition['akses'] ?? null) {
        $notes .= ' Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.';
    }

    $rows[] = [
        'route' => $route,
        'aliases' => [],
        'controller' => (string) ($routeDefinition['class'] ?? ''),
        'handler' => (string) ($routeDefinition['@'] ?? ''),
        'methods' => $methods,
        'response' => $response,
        'workspace' => $permissionData['permission'] === 'auth: public' ? 'public' : 'cooperative',
        'permission' => $permissionData['permission'],
        'capability' => $classified['capability'],
        'actions' => $classified['actions'],
        'risk' => riskFor($route, $classified['capability'], $classifiedDomain['domain'], $permissionData['blocked']),
        'menu' => $menu,
        'status' => $permissionData['blocked'] ? 'blocked' : 'legacy',
        'rollout_group' => rolloutGroupForRoute($route, $classifiedDomain['domain']),
        'source' => 'Link.php',
        'legacy_roles' => $legacyRoles,
        'notes' => $notes,
    ];
}

usort($rows, static fn (array $left, array $right): int => strcmp($left['route'], $right['route']));

$summary = [
    'total' => count($rows),
    'legacy' => count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'legacy')),
    'migrated' => count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'migrated')),
    'blocked' => count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'blocked')),
    'public' => count(array_filter($rows, static fn (array $row): bool => $row['permission'] === 'auth: public')),
    'critical' => count(array_filter($rows, static fn (array $row): bool => $row['risk'] === 'critical')),
    'legacy_null_access' => count(array_filter($legacyRoutes, static fn (array $route): bool => !array_key_exists('akses', $route) || $route['akses'] === null)),
    'legacy_empty_access' => count(array_filter($legacyRoutes, static fn (array $route): bool => isset($route['akses']) && is_array($route['akses']) && $route['akses'] === [])),
];

$machine = "<?php\n\n// Generated by development/scripts/access/audit-route-catalog.php.\nreturn "
    . var_export(['generated_from' => ['Link.php', 'app/HRD/Modules/*/module.php'], 'summary' => $summary, 'routes' => $rows], true)
    . ";\n";
$machine = preg_replace('/[ \t]+$/m', '', $machine) ?? $machine;

$markdown = [];
$markdown[] = '# Matriks Route dan Permission (Audit 16A)';
$markdown[] = '';
$markdown[] = '> Artefak read-only. File ini menggambarkan registry saat audit dan tidak mengubah authorization runtime.';
$markdown[] = '';
$markdown[] = '## Ringkasan';
$markdown[] = '';
$markdown[] = '- Route aktif: **' . $summary['total'] . '** (`' . $summary['legacy'] . '` legacy, `' . $summary['migrated'] . '` HRD migrated, `' . $summary['blocked'] . '` blocked).';
$markdown[] = '- Route publik yang diakui: **' . $summary['public'] . '**.';
$markdown[] = '- Route berisiko critical: **' . $summary['critical'] . '**.';
$markdown[] = '- Legacy tanpa `akses`/`akses=null`: **' . $summary['legacy_null_access'] . '**; legacy dengan `akses=[]`: **' . $summary['legacy_empty_access'] . '**.';
$markdown[] = '- Response manifest `file` ditampilkan sebagai `download` agar kontrak katalog konsisten.';
$markdown[] = '';
$markdown[] = '## Temuan yang wajib ditangani 16B-16F';
$markdown[] = '';
$markdown[] = '1. `akses=null` hanya boleh tersisa pada login, OTP, reset password, pendaftaran, logout, dan resource publik yang disetujui. `Master-Anggota-CRUD` dan `Layout` ditandai `blocked`.';
$markdown[] = '2. Method legacy diinferensikan dari nama route karena registry lama tidak memiliki kontrak method/response eksplisit. Jangan gunakan inferensi ini sebagai authorization final.';
$markdown[] = '3. Permission legacy pada matriks adalah kandidat `coop.<domain>.<action>`, bukan seed final. 16B harus memusatkan keputusan pada gate permission dan membership boundary.';
$markdown[] = '4. Hard delete, migration web, export data sensitif, payroll final, impersonation, role management, dan audit log harus memakai permission khusus serta logging perubahan.';
$markdown[] = '5. Menu yang tidak ditemukan dalam scan sidebar dicatat sebagai endpoint-only; endpoint tersebut tidak boleh dianggap aman hanya karena tidak terlihat di UI.';
$markdown[] = '6. Batas keanggotaan: akun dengan `noAnggota IS NOT NULL` tidak boleh dibuat/diaktifkan sebagai karyawan HRIS.';
$markdown[] = '';
$markdown[] = '## Matriks';
$markdown[] = '';
$markdown[] = '| Route | Alias | Controller/handler | Method | Response | Workspace | Rollout group | Permission | Capability | Risiko | Menu | Status |';
$markdown[] = '|---|---|---|---|---|---|---|---|---|---|---|---|';

foreach ($rows as $row) {
    $cell = static function (string $value): string {
        return str_replace(["\r", "\n", '|'], ['', '<br>', '\\|'], $value);
    };
    $controller = trim($row['controller'] . '@' . $row['handler'], '@');
    $markdown[] = '| ' . $cell($row['route'])
        . ' | ' . $cell(implode(', ', $row['aliases']))
        . ' | ' . $cell($controller)
        . ' | ' . $cell(implode(', ', $row['methods']))
        . ' | ' . $cell($row['response'])
        . ' | ' . $cell($row['workspace'])
        . ' | ' . $cell((string) ($row['rollout_group'] ?? ''))
        . ' | ' . $cell($row['permission'])
        . ' | ' . $cell($row['capability'] . ' (' . implode(', ', $row['actions']) . ')')
        . ' | ' . $cell($row['risk'])
        . ' | ' . $cell(implode(', ', $row['menu']))
        . ' | ' . $cell($row['status']) . ' |';
}

$markdown[] = '';
$markdown[] = '## Catatan per route';
$markdown[] = '';
foreach ($rows as $row) {
    $markdown[] = '- **' . $row['route'] . '** — ' . $row['notes'];
}

$output = implode(PHP_EOL, $markdown) . PHP_EOL;

if (in_array('--write', $argv, true)) {
    $directory = $root . '/development/Rencana/ACCESS';
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
    file_put_contents($root . '/app/Access/route-permission-matrix.php', $machine);
    file_put_contents($directory . DIRECTORY_SEPARATOR . 'ROUTE-PERMISSION-MATRIX.md', $output);
    echo 'Wrote ' . count($rows) . ' routes to app/Access and the audit report to development/Rencana/ACCESS.' . PHP_EOL;
    exit(0);
}

echo $output;
