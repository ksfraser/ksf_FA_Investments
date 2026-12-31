<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Investments\App;

use ksfraser\FrontAccounting\Common\App\AbstractFrontController;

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
