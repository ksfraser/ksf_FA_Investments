<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\DeathEventDTO;

/**
 * DAO for 0_ksf_investment_death_events - Death events / estate processing.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-036
 */
class DeathEventDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_death_events';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['owner_id'])) {
            $conditions[] = "owner_id = " . (int) $criteria['owner_id'];
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY date_of_death DESC, event_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search death events');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count death events');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(DeathEventDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, owner_id, date_of_death, date_reported,
            deemed_disposition_amount, capital_gain_on_death, spousal_rollover,
            spouse_crm_person_id, beneficiary_payout_amount,
            estate_inclusion_amount, taxes_withheld,
            final_tax_return_filed, clearance_certificate_obtained, status
        ) VALUES (
            " . (int) $dto->plan_id . ",
            " . (int) $dto->owner_id . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->date_of_death) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->date_reported ?? '') . "',
            " . (float) $dto->deemed_disposition_amount . ",
            " . (float) $dto->capital_gain_on_death . ",
            " . ($dto->spousal_rollover ? 1 : 0) . ",
            " . ($dto->spouse_crm_person_id === null ? 'NULL' : (int) $dto->spouse_crm_person_id) . ",
            " . (float) $dto->beneficiary_payout_amount . ",
            " . (float) $dto->estate_inclusion_amount . ",
            " . (float) $dto->taxes_withheld . ",
            " . ($dto->final_tax_return_filed ? 1 : 0) . ",
            " . ($dto->clearance_certificate_obtained ? 1 : 0) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create death event')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByOwner(int $ownerId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE owner_id = " . (int) $ownerId
            . " ORDER BY date_of_death DESC";
        $res = db_query($sql, 'Could not get death events by owner');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $eventId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE event_id = " . (int) $eventId;
        return (bool) db_query($sql, 'Could not delete death event');
    }
}
