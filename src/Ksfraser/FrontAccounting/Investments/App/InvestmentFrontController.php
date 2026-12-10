<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\App;

use ksfraser\FrontAccounting\Common\App\AbstractFrontController;

/**
 * InvestmentFrontController — FA front controller for amortization app.
 *
 * @package ksf_FA_Investments
 * @since   1.0.0
 *
 * @BABOK Related: FR-INV-001 (app shell / front controller)
 */
class InvestmentFrontController extends AbstractFrontController
{
    public function __construct(
        InvestmentAppShell $appShell,
        string $fallbackSecurityArea,
        string $path_to_root
    ) {
        parent::__construct($appShell, $fallbackSecurityArea, $path_to_root);
    }
}
