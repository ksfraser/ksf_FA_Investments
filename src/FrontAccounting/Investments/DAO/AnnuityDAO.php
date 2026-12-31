<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\AnnuityDTO;

/**
 * DAO for 0_ksf_investment_annuities - Annuities.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-033
 */
class AnnuityDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_annuities';
    }

    public function search(array $criteria, int $limit = 100, int $offset = 0): array
    {
        $conditions = [];
        if (isset($criteria['plan_id'])) {
            $conditions[] = "plan_id = " . (int) $criteria['plan_id'];
        }
        if (isset($criteria['annuitant_crm_person_id'])) {
            $conditions[] = "annuitant_crm_person_id = " . (int) $criteria['annuitant_crm_person_id'];
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY commencement_date ASC, annuity_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search annuities');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count annuities');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(AnnuityDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, annuitant_crm_person_id, issuer, contract_number,
            annuity_type, purchase_price, monthly_payout, payout_frequency,
            commencement_date, deferral_period_months, period_certain_years,
            guarantee_period_years, beneficiary_on_death, spousal_continuation,
            current_value, status
        ) VALUES (
            " . ($dto->plan_id === null ? 'NULL' : (int) $dto->plan_id) . ",
            " . ($dto->annuitant_crm_person_id === null ? 'NULL' : (int) $dto->annuitant_crm_person_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->issuer) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->contract_number) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->annuity_type) . "',
            " . (float) $dto->purchase_price . ",
            " . (float) $dto->monthly_payout . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->payout_frequency) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->commencement_date) . "',
            " . (int) $dto->deferral_period_months . ",
            " . ($dto->period_certain_years === null ? 'NULL' : (int) $dto->period_certain_years) . ",
            " . ($dto->guarantee_period_years === null ? 'NULL' : (int) $dto->guarantee_period_years) . ",
            " . ($dto->beneficiary_on_death ? 1 : 0) . ",
            " . ($dto->spousal_continuation ? 1 : 0) . ",
            " . (float) $dto->current_value . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create annuity')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByPlan(int $planId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE plan_id = " . (int) $planId
            . " ORDER BY commencement_date ASC";
        $res = db_query($sql, 'Could not get annuities by plan');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $annuityId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE annuity_id = " . (int) $annuityId;
        return (bool) db_query($sql, 'Could not delete annuity');
    }
}
