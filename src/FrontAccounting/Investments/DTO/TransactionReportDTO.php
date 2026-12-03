<?php
declare(strict_types=1);

namespace ksfraser\FrontAccounting\Investments\DTO;

/**
 * Data transfer object for an investment transaction report row.
 *
 * Represents a unified transaction record across contributions, withdrawals,
 * and the investment transaction register (inv_trans). Includes GL linking
 * information and tax implication indicators for reporting.
 *
 * @since 2.4.3-1
 * @BABOK Related: FR-INV-046
 */
class TransactionReportDTO
{
    public $transaction_id;
    public $plan_id;
    public $owner_id;
    public $security_id;
    public $symbol;
    public $sub_type;           // contribution, withdrawal, purchase, sale, transfer, dividend, interest, split, reverse_split, cancel, revaluation
    public $quantity;
    public $price;
    public $amount;
    public $transaction_date;
    public $memo;
    public $gl_trans_type;      // FA gl_trans.type
    public $gl_trans_no;        // FA gl_trans.type_no
    public $source_table;       // contributions, withdrawals, inv_trans
    public $tax_deductible;     // 1 if tax-deductible (RRSP/FHSA contribution)
    public $tax_withheld;       // tax withheld amount
    public $tax_implication;    // 'none', 'deductible', 'taxable', 'withholding', 'capital_gain'
    public $tax_slip_type;      // T4RSP, T4RIF, T4FHSA, T4A, T5, NR4
    public $gl_account_code;    // GL account code from mapping
    public $reconciled;         // 1 if GL entry matches inv_trans record

    public function __construct(array $data = [])
    {
        $this->transaction_id    = isset($data['transaction_id']) ? (int) $data['transaction_id'] : null;
        $this->plan_id           = isset($data['plan_id']) ? (int) $data['plan_id'] : null;
        $this->owner_id          = isset($data['owner_id']) ? (int) $data['owner_id'] : null;
        $this->security_id       = isset($data['security_id']) ? (int) $data['security_id'] : null;
        $this->symbol            = $data['symbol'] ?? '';
        $this->sub_type          = $data['sub_type'] ?? '';
        $this->quantity          = (float) ($data['quantity'] ?? 0.0);
        $this->price             = (float) ($data['price'] ?? 0.0);
        $this->amount            = (float) ($data['amount'] ?? 0.0);
        $this->transaction_date  = $data['transaction_date'] ?? null;
        $this->memo              = $data['memo'] ?? '';
        $this->gl_trans_type     = isset($data['gl_trans_type']) ? (int) $data['gl_trans_type'] : null;
        $this->gl_trans_no       = isset($data['gl_trans_no']) ? (int) $data['gl_trans_no'] : null;
        $this->source_table      = $data['source_table'] ?? '';
        $this->tax_deductible    = (bool) ($data['tax_deductible'] ?? false);
        $this->tax_withheld      = (float) ($data['tax_withheld'] ?? 0.0);
        $this->tax_implication   = $data['tax_implication'] ?? 'none';
        $this->tax_slip_type     = $data['tax_slip_type'] ?? '';
        $this->gl_account_code   = $data['gl_account_code'] ?? '';
        $this->reconciled        = (bool) ($data['reconciled'] ?? false);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Get a display label for the transaction type.
     *
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getTypeLabel(): string
    {
        $labels = [
            'contribution'       => 'Contribution',
            'withdrawal'         => 'Withdrawal',
            'purchase'           => 'Purchase',
            'sale'               => 'Sale',
            'transfer_in'        => 'Transfer In',
            'transfer_out'       => 'Transfer Out',
            'dividend'           => 'Dividend',
            'interest'           => 'Interest',
            'capital_gain_distribution' => 'Capital Gain Dist.',
            'return_of_capital'  => 'Return of Capital',
            'foreign_dividend'   => 'Foreign Dividend',
            'split'              => 'Stock Split',
            'reverse_split'      => 'Reverse Split',
            'cancel'             => 'Cancel',
            'revaluation'        => 'Revaluation',
        ];
        return $this->sub_type ? ($labels[$this->sub_type] ?? ucfirst($this->sub_type)) : 'Unknown';
    }

    /**
     * Get a CSS class for the tax implication badge.
     *
     * @return string
     * @since 2.4.3-1
     * @BABOK Related: FR-INV-046
     */
    public function getTaxBadgeClass(): string
    {
        $classes = [
            'deductible'    => 'badge tax-deductible',
            'taxable'       => 'badge tax-taxable',
            'withholding'   => 'badge tax-withheld',
            'capital_gain'  => 'badge tax-capital-gain',
            'none'          => 'badge tax-none',
        ];
        return $classes[$this->tax_implication] ?? 'badge tax-none';
    }
}
