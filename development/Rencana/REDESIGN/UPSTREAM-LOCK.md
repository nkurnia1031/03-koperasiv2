# Upstream Lock TasteSkill

| Kunci | Nilai |
|---|---|
| Repository | `https://github.com/Leonxlnx/taste-skill` |
| Skill path | `skills/redesign-skill` |
| Install name | `redesign-existing-projects` |
| Commit | `e988add20dab0fa97d7a76781c48961c8184288e` |
| SHA-256 SKILL.md | `98AD3E5B051BFB71B2795F7E8A6AA0D32B51EE095606C098A4B2822AC07926C9` |
| Lisensi | MIT, Copyright (c) 2026 Leonxlnx |
| Dipasang | 9 Agustus 2026 |

## Instalasi terpin

Gunakan skill `skill-installer` bawaan Codex. Pada lingkungan saat ini perintah ekuivalennya:

```powershell
python "$env:USERPROFILE\.codex\skills\.system\skill-installer\development\scripts\install-skill-from-github.py" `
  --repo Leonxlnx/taste-skill `
  --path skills/redesign-skill `
  --ref e988add20dab0fa97d7a76781c48961c8184288e `
  --name redesign-existing-projects
```

Tutup dan mulai sesi agent baru setelah instalasi. Jangan memasang `main` tanpa `--ref` karena
hasil agent dapat berubah ketika upstream diperbarui.

## Verifikasi

```powershell
$skill = "$env:USERPROFILE\.codex\skills\redesign-existing-projects\SKILL.md"
Get-FileHash -Algorithm SHA256 -LiteralPath $skill
Select-String -LiteralPath $skill -Pattern '^name: redesign-existing-projects$'
```

Jika hash berbeda, hentikan tahap redesign. Audit perubahan upstream, ubah lock melalui PR
terpisah, lalu jalankan ulang baseline. Skill tidak disalin ke repository; dokumen ini menjaga
pin dan atribusi lisensinya.

