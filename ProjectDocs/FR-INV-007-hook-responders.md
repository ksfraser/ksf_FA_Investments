# Functional Requirement — FR-INV-007 Hook Responders

**Related**: BR-INV-001, ARCH-INV-003, UC-INV-001

## Description
`hooks_ksf_FA_Investments` implements the 4-method discovery contract
(`getModuleConstants`, `getModuleCapabilities`, `hasCapability`,
`respondToCapabilityRequest`) and dispatches `invest:<action>` to services.
Cross-module native access via `hook_invoke_first('ksf_FA_NativeResponder',
'FETCH_GL_ACCOUNT'|'CREATE_GL_ACCOUNT'|'CREATE_GL_TRANS'|...)`, never direct
class instantiation.

## Acceptance Criteria
- 4-method contract implemented and returns constants/capabilities.
- `invest:search`, `invest:create`, `invest:update`, `invest:delete` dispatched
  for plans, securities, holdings, contributions, withdrawals.
- Capability discovery works when module active and inactive (graceful).

## Code File(s)
`hooks.php`

## Test
UT-INV-007-001-001, UT-INV-007-001-002

## @BABOK Related
FR-INV-007
