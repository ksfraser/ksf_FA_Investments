<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DAO;

use ksfraser\FrontAccounting\Investments\DTO\RealEstateDTO;

/**
 * DAO for 0_ksf_investment_real_estate - Personal real estate.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-032
 */
class RealEstateDAO
{
    private $table;

    public function __construct()
    {
        $this->table = TB_PREF . 'ksf_investment_real_estate';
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
        if (isset($criteria['property_type']) && $criteria['property_type'] !== '') {
            $conditions[] = "property_type = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['property_type']) . "'";
        }
        if (isset($criteria['province']) && $criteria['province'] !== '') {
            $conditions[] = "province = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['province']) . "'";
        }
        if (isset($criteria['status']) && $criteria['status'] !== '') {
            $conditions[] = "status = '" . mysqli_real_escape_string($GLOBALS['db'], $criteria['status']) . "'";
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT * FROM {$this->table} {$where}
            ORDER BY purchase_date DESC, re_id DESC
            LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $res = db_query($sql, 'Could not search real estate');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function countAll(): int
    {
        $res = db_query("SELECT COUNT(*) AS c FROM {$this->table}", 'Could not count real estate');
        $row = db_fetch_assoc($res);
        return (int) $row['c'];
    }

    public function create(RealEstateDTO $dto): int
    {
        $sql = "INSERT INTO {$this->table} (
            plan_id, owner_id, property_type, address, city, province, postal_code,
            purchase_date, purchase_price, current_appraised_value,
            last_appraisal_date, next_appraisal_date, mortgage_balance,
            annual_property_tax, annual_insurance, status
        ) VALUES (
            " . ($dto->plan_id === null ? 'NULL' : (int) $dto->plan_id) . ",
            " . ($dto->owner_id === null ? 'NULL' : (int) $dto->owner_id) . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->property_type) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->address) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->city) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->province) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->postal_code) . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->purchase_date) . "',
            " . (float) $dto->purchase_price . ",
            " . (float) $dto->current_appraised_value . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->last_appraisal_date ?? '') . "',
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->next_appraisal_date ?? '') . "',
            " . (float) $dto->mortgage_balance . ",
            " . (float) $dto->annual_property_tax . ",
            " . (float) $dto->annual_insurance . ",
            '" . mysqli_real_escape_string($GLOBALS['db'], $dto->status) . "'
        )";
        if (!db_query($sql, 'Could not create real estate')) {
            return 0;
        }
        return (int) db_insert_id($GLOBALS['db'], $this->table);
    }

    public function getByOwner(int $ownerId): array
    {
        $sql = "SELECT * FROM {$this->table}
            WHERE owner_id = " . (int) $ownerId
            . " ORDER BY purchase_date DESC";
        $res = db_query($sql, 'Could not get real estate by owner');
        $rows = [];
        while ($row = db_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function delete(int $reId): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE re_id = " . (int) $reId;
        return (bool) db_query($sql, 'Could not delete real estate');
    }
}
