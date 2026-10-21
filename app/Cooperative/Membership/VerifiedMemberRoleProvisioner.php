<?php

declare(strict_types=1);

namespace app\Cooperative\Membership;

/** Assigns the cooperative member role only after the membership is verified. */
final class VerifiedMemberRoleProvisioner
{
    public function __construct(private readonly object $connection)
    {
    }

    /**
     * Create the member-role assignment once for an active, verified cooperative member.
     * Existing assignments, explicit revocations, and other active cooperative roles are preserved.
     */
    public function ensure(int $memberId, int $assignedBy): void
    {
        if ($memberId < 1 || $assignedBy < 1) {
            return;
        }

        $ownsTransaction = !$this->connection->inTransaction();
        if ($ownsTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            // Serialize repeated verification requests for the same account.
            $this->connection->run(
                'SELECT idAnggota FROM anggota WHERE idAnggota = ? FOR UPDATE',
                $memberId
            );
            $this->connection->run(
                "INSERT INTO hr_account_roles (idAnggota, role_id, effective_from, effective_until, assigned_by)
                 SELECT DISTINCT a.idAnggota, member_role.id, CURRENT_DATE(), NULL, ?
                 FROM anggota a
                 JOIN hr_roles member_role
                   ON member_role.code = 'cooperative_member'
                  AND member_role.workspace = 'cooperative'
                  AND member_role.is_active = 1
                  AND (member_role.deleted_at IS NULL OR member_role.deleted_at = '0000-00-00 00:00:00')
                 WHERE a.idAnggota = ?
                   AND COALESCE(TRIM(a.noAnggota), '') <> ''
                   AND LOWER(TRIM(COALESCE(a.level, ''))) = 'anggota'
                   AND LOWER(TRIM(COALESCE(a.status, ''))) = 'aktif'
                   AND EXISTS (SELECT 1 FROM verifikasi verified WHERE verified.idAnggota = a.idAnggota)
                   AND NOT EXISTS (
                       SELECT 1 FROM hr_account_roles history
                       WHERE history.idAnggota = a.idAnggota AND history.role_id = member_role.id
                   )
                   AND NOT EXISTS (
                       SELECT 1
                       FROM hr_account_roles other_assignment
                       JOIN hr_roles other_role ON other_role.id = other_assignment.role_id
                       WHERE other_assignment.idAnggota = a.idAnggota
                         AND other_role.code <> 'cooperative_member'
                         AND other_role.workspace IN ('cooperative', 'global')
                         AND other_role.is_active = 1
                         AND (other_role.deleted_at IS NULL OR other_role.deleted_at = '0000-00-00 00:00:00')
                         AND other_assignment.effective_from <= CURRENT_DATE()
                         AND (other_assignment.effective_until IS NULL OR other_assignment.effective_until >= CURRENT_DATE())
                   )",
                $assignedBy,
                $memberId
            );

            if ($ownsTransaction) {
                $this->connection->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $exception;
        }
    }
}
