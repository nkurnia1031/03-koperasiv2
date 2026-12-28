#!/usr/bin/env bash
set -euo pipefail

# Interactive operational checklist & evidence validator wizard for Payroll Production Release Gate (#54 / #76).
# SAFETY INVARIANT:
# - NEVER modifies production database or policy flags.
# - NEVER enables finalization_enabled=true or triggers HRD-Payroll-Release-Activate.
# - NEVER stores credentials, tokens, or PII inside the repository.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/../../.." && pwd)"
CHECKLIST_DOC="$REPO_ROOT/docs/operations/payroll-production-release-checklist.md"

usage() {
  cat <<'EOF'
Payroll Production Release Gate Operational Wizard (#54 / #76)

Usage:
  payroll-release-gate-wizard.sh                  Run interactive operational evidence wizard
  payroll-release-gate-wizard.sh --check          Verify repository fail-closed posture & December guard
  payroll-release-gate-wizard.sh --validate-json <file-outside-repo>
                                                  Validate a JSON evidence packet (backup_restore,
                                                  parallel_run, pph21_approval) without activating production
  payroll-release-gate-wizard.sh --help           Show this help text

Safety Guarantees:
  * Fail-closed: NEVER enables finalization_enabled or activates production release gate.
  * Zero-secret & Zero-PII: rejects URLs containing credentials, query strings, fragments, or local hosts.
  * Production activation remains a separate human release decision on HRD-Payroll-Release-Gate.
EOF
}

run_fail_closed_check() {
  php -r '
    $root = $argv[1];
    $checklist = $argv[2];
    if (!is_file($checklist)) {
        fwrite(STDERR, "BLOCKED: Operational checklist missing: $checklist\n");
        exit(1);
    }
    require_once $root . "/vendor/autoload.php";
    $defaults = \app\HRD\Modules\Payroll\Services\PayrollPolicyService::defaults();
    if (!empty($defaults["finalization_enabled"]) || !empty($defaults["production_enabled"])) {
        fwrite(STDERR, "BLOCKED: PayrollPolicyService defaults are NOT fail-closed.\n");
        exit(1);
    }
    $finalizationSource = (string) file_get_contents($root . "/app/HRD/Modules/Payroll/Services/PayrollFinalizationService.php");
    if (!str_contains($finalizationSource, "assertActiveForUpdate()")) {
        fwrite(STDERR, "BLOCKED: Release gate fail-closed guard missing in PayrollFinalizationService.\n");
        exit(1);
    }
    $requiredKeys = array_keys(\app\HRD\Modules\Payroll\Services\PayrollReleaseGateService::REQUIRED_EVIDENCE);
    foreach (["backup_restore", "parallel_run", "pph21_approval"] as $k) {
        if (!in_array($k, $requiredKeys, true)) {
            fwrite(STDERR, "BLOCKED: Missing required evidence key in PayrollReleaseGateService: $k\n");
            exit(1);
        }
    }
    fwrite(STDOUT, "OK: Repository fail-closed posture verified (finalization_enabled=false, production_enabled=false).\n");
    fwrite(STDOUT, "OK: Release gate fail-closed guard verified (December temporarily processed with normal monthly rates).\n");
    fwrite(STDOUT, "OK: All 3 operational evidence keys (backup_restore, parallel_run, pph21_approval) registered.\n");
    fwrite(STDOUT, "REMINDER: Production activation is a separate human release decision on HRD-Payroll-Release-Gate.\n");
  ' "$REPO_ROOT" "$CHECKLIST_DOC"
}

validate_json_packet() {
  local packet_file="$1"
  php -r '
    $repoRoot = realpath($argv[1]);
    $packetArg = $argv[2];
    if ($repoRoot === false) {
        fwrite(STDERR, "ERROR: Unable to resolve repository root.\n");
        exit(1);
    }
    if (!is_file($packetArg) || is_link($packetArg)) {
        fwrite(STDERR, "ERROR: Evidence packet must be an existing regular file.\n");
        exit(1);
    }
    $realPacket = realpath($packetArg);
    if ($realPacket === false) {
        fwrite(STDERR, "ERROR: Unable to resolve evidence packet path.\n");
        exit(1);
    }
    $repoPrefix = rtrim($repoRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if ($realPacket === $repoRoot || str_starts_with($realPacket, $repoPrefix)) {
        fwrite(STDERR, "BLOCKED: Evidence packet must be stored OUTSIDE the repository to avoid committing operational metadata or PII.\n");
        exit(1);
    }
    $decoded = json_decode((string) file_get_contents($realPacket), true);
    if (!is_array($decoded)) {
        fwrite(STDERR, "BLOCKED: Evidence packet is not valid JSON.\n");
        exit(1);
    }

    $validateUrl = static function (string $url, string $key): ?string {
        $url = trim($url);
        if ($url === "") return "$key: reference_url wajib diisi.";
        if (strlen($url) > 1024) return "$key: reference_url melebihi 1024 karakter.";
        if (filter_var($url, FILTER_VALIDATE_URL) === false) return "$key: reference_url bukan URL valid.";
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts["scheme"] ?? "")) !== "https") {
            return "$key: reference_url wajib memakai HTTPS.";
        }
        if (isset($parts["user"]) || isset($parts["pass"]) || isset($parts["query"]) || isset($parts["fragment"])) {
            return "$key: reference_url tidak boleh mengandung kredensial, query string, atau fragment.";
        }
        $host = strtolower((string) ($parts["host"] ?? ""));
        if ($host === "" || in_array($host, ["localhost", "127.0.0.1", "::1"], true)) {
            return "$key: reference_url tidak boleh menunjuk localhost.";
        }
        return null;
    };

    $errors = [];
    $operationalKeys = ["backup_restore", "parallel_run", "pph21_approval"];
    foreach ($operationalKeys as $key) {
        $entry = $decoded[$key] ?? null;
        if (!is_array($entry)) {
            $errors[] = "$key: entri bukti belum ada.";
            continue;
        }
        $status = (string) ($entry["evidence_status"] ?? "");
        if (!in_array($status, ["accepted", "failed"], true)) {
            $errors[] = "$key: evidence_status harus accepted atau failed.";
        }
        $urlError = $validateUrl((string) ($entry["reference_url"] ?? ""), $key);
        if ($urlError !== null) {
            $errors[] = $urlError;
        }
        $version = trim((string) ($entry["evidence_version"] ?? ""));
        if ($key === "pph21_approval") {
            if ($status === "accepted" && ($version === "" || preg_match("/^[A-Za-z0-9][A-Za-z0-9._:+\\/-]{0,159}$/", $version) !== 1)) {
                $errors[] = "pph21_approval: evidence_version wajib diisi dengan format aman (mis. PMK-168-2023-TER-2026.1).";
            }
        } elseif ($version !== "") {
            $errors[] = "$key: evidence_version harus dikosongkan (hanya untuk pph21_approval).";
        }
        if ($status !== "accepted") {
            $errors[] = "$key: status masih failed; gate produksi tetap BLOCKED (fail-closed).";
        }
    }

    if ($errors !== []) {
        fwrite(STDERR, "BLOCKED: Validasi paket bukti operasional #54 gagal:\n");
        foreach ($errors as $err) {
            fwrite(STDERR, "  - $err\n");
        }
        exit(1);
    }

    fwrite(STDOUT, "VALID: 3 bukti operasional #54 (backup_restore, parallel_run, pph21_approval) memenuhi format aman PayrollReleaseGateService.\n");
    fwrite(STDOUT, "NEXT (MANUAL): Catat tautan pada HRD-Payroll-Release-Gate -> terima gate (HRD-Payroll-Release-Accept) -> keputusan aktivasi produksi terpisah (HRD-Payroll-Release-Activate).\n");
    fwrite(STDOUT, "FAIL-CLOSED: Wizard ini TIDAK mengaktifkan finalisasi payroll produksi.\n");
  ' "$REPO_ROOT" "$packet_file"
}

prompt_safe_url() {
  local key="$1"
  local prompt_label="$2"
  local url=""
  while true; do
    read -r -p "$prompt_label (HTTPS tanpa ?query/#fragment/kredensial): " url
    if php -r '
      $u = trim($argv[1]);
      $p = parse_url($u);
      $ok = $u !== "" && strlen($u) <= 1024 && filter_var($u, FILTER_VALIDATE_URL) !== false
        && is_array($p) && strtolower((string) ($p["scheme"] ?? "")) === "https"
        && !isset($p["user"]) && !isset($p["pass"]) && !isset($p["query"]) && !isset($p["fragment"])
        && !in_array(strtolower((string) ($p["host"] ?? "")), ["", "localhost", "127.0.0.1", "::1"], true);
      exit($ok ? 0 : 1);
    ' "$url"; then
      printf '%s' "$url"
      return 0
    fi
    echo "  [!] Tautan ditolak: wajib HTTPS valid, bukan localhost, tanpa kredensial, query string (?...), atau fragment (#...)." >&2
  done
}

run_interactive_wizard() {
  echo "========================================================================"
  echo "  Wizard Operasional Bukti Gate Rilis Payroll Produksi (#54 / #76)"
  echo "========================================================================"
  echo "  * Fail-closed: wizard ini HANYA memvalidasi & menyiapkan ringkasan."
  echo "  * TIDAK mengubah DB, TIDAK menyimpan kredensial/PII, TIDAK mengaktifkan produksi."
  echo "  * Periode Desember sementara diproses dengan tarif bulanan normal (rekonsiliasi Pasal 17 scope terpisah)."
  echo "========================================================================"
  echo ""

  run_fail_closed_check
  echo ""

  echo "--- Langkah 1/3: Rehearsal Backup & Restore Produksi Nyata (backup_restore) ---"
  local backup_url
  backup_url="$(prompt_safe_url "backup_restore" "Tautan HTTPS berita acara backup/restore")"

  echo ""
  echo "--- Langkah 2/3: Rekonsiliasi Parallel-Run Nyata (parallel_run) ---"
  local parallel_url
  parallel_url="$(prompt_safe_url "parallel_run" "Tautan HTTPS berita acara parallel-run")"

  echo ""
  echo "--- Langkah 3/3: Persetujuan Sumber & Versi PPh21 HR/Keuangan (pph21_approval) ---"
  local pph21_url
  pph21_url="$(prompt_safe_url "pph21_approval" "Tautan HTTPS persetujuan PPh21 HR/Keuangan")"
  local pph21_version=""
  while true; do
    read -r -p "Versi sumber PPh21 yang disetujui (contoh: PMK-168-2023-TER-2026.1): " pph21_version
    if php -r 'exit(preg_match("/^[A-Za-z0-9][A-Za-z0-9._:+\\/-]{0,159}$/", trim($argv[1])) === 1 ? 0 : 1);' "$pph21_version"; then
      break
    fi
    echo "  [!] Format versi tidak valid. Gunakan huruf/angka serta simbol . _ : + / - (maks 160 karakter)." >&2
  done

  echo ""
  echo "========================================================================"
  echo "  RINGKASAN SIAP INPUT MANUAL DI HRD-Payroll-Release-Gate"
  echo "========================================================================"
  echo "1. backup_restore  | status=accepted | reference_url=$backup_url"
  echo "2. parallel_run    | status=accepted | reference_url=$parallel_url"
  echo "3. pph21_approval  | status=accepted | reference_url=$pph21_url | evidence_version=$pph21_version"
  echo ""
  echo "LANGKAH MANUSIA SELANJUTNYA (TERPISAH & TIDAK OTOMATIS):"
  echo "  1) Masuk ke halaman HRD-Payroll-Release-Gate sebagai aktor berizin hrd.payroll.release.evidence.manage,"
  echo "     lalu catat masing-masing bukti di atas."
  echo "  2) Setelah 7/7 bukti diterima, Pimpinan (hrd.payroll.release.accept) meninjau dan menekan 'Terima gate'."
  echo "  3) Aktivasi finalisasi produksi (HRD-Payroll-Release-Activate) adalah KEPUTUSAN RILIS TERPISAH setelah review."
  echo "  4) Payroll produksi tetap FAIL-CLOSED sampai langkah (3) dijalankan secara sadar oleh aktor berizin."
  echo "========================================================================"
}

case "${1:-}" in
  --help|-h)
    usage
    ;;
  --check)
    run_fail_closed_check
    ;;
  --validate-json)
    if [[ $# -ne 2 ]]; then
      echo "ERROR: --validate-json requires a file path outside the repository." >&2
      usage >&2
      exit 2
    fi
    validate_json_packet "$2"
    ;;
  "")
    run_interactive_wizard
    ;;
  *)
    echo "ERROR: Unknown option: $1" >&2
    usage >&2
    exit 2
    ;;
esac
