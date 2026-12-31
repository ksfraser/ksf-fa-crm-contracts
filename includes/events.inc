<?php
declare(strict_types=1);

if (!function_exists('hook_invoke_all')) {
    return;
}

function crm_contract_state_changed($contractId, $fromState, $toState, $meta = array()) {
    $data = array(
        'contract_id' => $contractId,
        'from_state' => $fromState,
        'to_state' => $toState,
        'meta' => $meta,
    );
    hook_invoke_all('CRM_CONTRACT_STATE_CHANGED', $data);
}
