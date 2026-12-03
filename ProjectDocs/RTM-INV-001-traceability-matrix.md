# Requirements Traceability Matrix (RTM) — ksf_FA_Investments

**Module Code**: INV
**Numbering Scheme**: BR-* / FR-* / ARCH-* / UC-* / UT-* / UAT-*, prefixed with `INV-`.

---

## 1. Requirement → Code → Test

| Req ID | Requirement Summary | Code File(s) | Unit Test | Status |
|--------|--------------------|--------------|-----------|--------|
| FR-INV-001 | Plan type registry | `src/.../DAO/PlanTypeDAO.php` (core `PlanTypeEngine`), `sql/install.sql` | UT-INV-001-001-001 | Covered |
| FR-INV-002 | GL account creation/mapping | `src/.../DAO/GLMappingDAO.php`, `src/.../Service/GLMappingService.php` | UT-INV-002-001-001 | Planned |
| FR-INV-003 | Contribution posting | `src/.../Service/ContributionService.php`, `JournalPostingService.php` | UT-INV-003-001-001 | Covered |
| FR-INV-004 | Withdrawal posting | `src/.../Service/WithdrawalService.php`, `JournalPostingService.php` | UT-INV-004-001-001 | Covered |
| FR-INV-005 | Tax-year ledger | `src/.../Service/TaxEngineService.php`, `DAO/TaxYearDAO.php` | UT-INV-005-001-001 | Covered |
| FR-INV-006 | Security/asset tracking | `src/.../Service/SecurityService.php`, `RevaluationService.php` | UT-INV-006-001-001 | Planned |
| FR-INV-007 | Hook responders | `hooks.php` | UT-INV-007-001-001 | Planned |
| FR-INV-008 | Front controller + tabs | `index.php`, `App/...`, `Controller/...` | UT-INV-008-001-001 | Planned |
| FR-INV-009 | Beneficiary/death/authorization | `DAO/BeneficiaryDAO.php`, `Service/BeneficiaryService.php`, `DTO/BeneficiaryDTO.php` | UT-INV-014-001-001 | Covered |
| FR-INV-010 | Scenario gating (CRM optional) | `src/.../Service/ScenarioService.php`, `hooks.php` | UT-INV-010-001-001 | Planned |
| FR-INV-011 | track_securities one-way flag | `src/.../Service/PlanService.php` | UT-INV-011-001-001 | Planned |
| FR-INV-012 | Country default + tax rules | `src/.../Service/CountryService.php`, `sql/install.sql` | UT-INV-012-001-001 | Planned |
| FR-INV-013 | Multiple accounts per owner | `DAO/PlanDAO.php`, `Service/PlanService.php`, `sql/install.sql` | UT-INV-013-001-001 | Covered |
| FR-INV-014 | Beneficiaries revocable/irrevocable | `DAO/BeneficiaryDAO.php`, `Service/BeneficiaryService.php`, `DTO/BeneficiaryDTO.php` | UT-INV-014-001-001, -002 | Covered |
| FR-INV-015 | Successor holder, no deemed disposition | `Service/BeneficiaryService.php`, `DAO/PlanDAO.php` | UT-INV-015-001-001, -002 | Covered |
| FR-INV-016 | Multiple account management UI | `Controller/PlansTabController.php`, `DAO/PlanDAO.php`, `DAO/GLMappingDAO.php` | UT-INV-016-001-001 | Planned |
| FR-INV-017 | Investment purchase screen | `Controller/PurchaseTabController.php`, `Service/PurchaseService.php`, `DTO/PurchaseDTO.php` | UT-INV-017-001-001 | Covered |
| FR-INV-018 | Allow negative balance flag | `DAO/PlanDAO.php`, `Service/PlanService.php`, `Service/PurchaseService.php` | UT-INV-018-001-001 | Covered |
| FR-INV-019 | Investment sale | `Controller/SaleTabController.php`, `Service/SaleService.php`, `DTO/SaleDTO.php` | UT-INV-019-001-001 | Covered |
| FR-INV-020 | Asset transfer between accounts | `Controller/TransferTabController.php`, `Service/TransferService.php`, `DTO/TransferDTO.php` | UT-INV-020-001-001 | Covered |
| FR-INV-021 | Investment transaction register (inv_trans) | `DAO/InvTransDAO.php`, `Service/InvTransService.php`, `DTO/InvTransDTO.php` | UT-INV-021-001-001 | Covered |
| FR-INV-022 | Security price management | `Controller/PricesTabController.php`, `DAO/SecurityPriceDAO.php`, `DAO/SecurityDAO.php` | UT-INV-022-001-001 | Covered |
| FR-INV-023 | Investment data integrity | `Service/JournalPostingService.php`, `Service/InvestmentIntegrityService.php`, `Controller/IntegrityTabController.php`, `hooks.php` | UT-INV-023-001-001 | Covered |
| FR-INV-024 | Beneficial owner / household records | `DAO/OwnerDAO.php`, `Service/OwnerService.php`, `DTO/OwnerDTO.php`, `Controller/OwnersTabController.php` | UT-INV-024-001-001 | Covered |
| FR-INV-025 | Income / distribution tracking | `DAO/IncomeDistributionDAO.php`, `Service/IncomeDistributionService.php`, `DTO/IncomeDistributionDTO.php`, `Controller/IncomeTabController.php` | UT-INV-025-001-001 | Covered |
| FR-INV-026 | Fee tracking | `DAO/FeeDAO.php`, `Service/FeeService.php`, `DTO/FeeDTO.php`, `Controller/FeesTabController.php` | UT-INV-026-001-001 | Covered |
| FR-INV-027 | Plan rule enforcement | `Service/PlanRuleEnforcementService.php`, `Controller/RulesTabController.php` | UT-INV-027-001-001 | Covered |
| FR-INV-028 | Tax slip generation | `Service/TaxSlipService.php`, `Controller/TaxSlipTabController.php` | UT-INV-028-001-001 | Covered |
| FR-INV-029 | Wealth aggregation per owner | `Service/OwnerWealthService.php`, `DTO/WealthSummaryVO.php`, `Controller/WealthTabController.php`, `Controller/OwnersTabController.php` | UT-INV-029-001-001 | Covered |
| FR-INV-030 | Investment transaction register (inv_trans) | `DAO/InvTransDAO.php`, `Service/InvTransService.php`, `DTO/InvTransDTO.php` | UT-INV-030-001-001 | Covered |
| FR-INV-031 | Investment transaction report | `Controller/TransactionReportTabController.php`, `Service/InvestmentTransactionReportService.php`, `DAO/TransactionReportDAO.php`, `DTO/TransactionReportDTO.php` | UT-INV-031-001-001 | Covered |
| FR-INV-032 | Investment transaction export (CSV/PDF) | `Controller/TransactionReportTabController.php`, `Service/InvestmentTransactionReportService.php` | UT-INV-032-001-001 | Covered |

---

## 2. Non-Functional Requirements → Code → Test

| Req ID | Requirement Summary | Code File(s) | Test | Status |
|--------|--------------------|--------------|------|--------|
| NFR-INV-001 | PHP 7.3 compatible | `composer.json`, all PHP | `php -l` | Covered |
| NFR-INV-002 | FA 2.4.x integration | `hooks.php`, `index.php` | Manual activation | Planned |
| NFR-INV-003 | TB_PREF / 0_ prefix | All SQL, `TB_PREF` constant | Code review | Covered |
| NFR-INV-004 | Native db_* at runtime | All DAOs | Code review | Covered |
| NFR-INV-005 | Hook boundary via NativeResponder | `Service/JournalPostingService.php` | Code review | Covered |
| NFR-INV-006 | Core/wrapper split | `ksf_investment` + `ksf_FA_Investments` | Repo layout | Covered |
| NFR-INV-007 | @BABOK traceability | All source files | Tag audit | Covered |
| NFR-INV-008 | 100% test coverage target | `tests/Unit/*` | PHPUnit coverage | Planned |
