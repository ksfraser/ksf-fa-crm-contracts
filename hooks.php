<?php
declare(strict_types=1);
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) { require_once $autoload_path; }
require_once __DIR__ . '/includes/common.inc';
require_once __DIR__ . '/includes/events.inc';
use ksfraser\RelatedTo\DTO\RelatedRecordDto;
use ksfraser\FrontAccounting\Common\Traits\WorkflowHooksTrait;
if (!defined('SS_KSF_CRM')) {
    define('SS_KSF_CRM', 114 << 8);
}
if (!defined('SA_KSF_CRM_CONTRACTS_VIEW')) {
    define('SA_KSF_CRM_CONTRACTS_VIEW', SS_KSF_CRM | 45);
    define('SA_KSF_CRM_CONTRACTS_MANAGE', SS_KSF_CRM | 46);
    define('SA_KSF_CRM_CONTRACTS_ADMIN', SS_KSF_CRM | 47);
}
class hooks_ksf_FA_CRM_Contracts extends hooks {
    use WorkflowHooksTrait;
    const RESPONDERS = array('RELATED_TO_FIELDS', 'CRM_CONTRACTS_RESOLVE', 'CRM_CONTRACTS_FIELDS', 'CRM_CONTRACTS_LIST', 'authorize', 'contracts_before_save', 'contracts_after_save', 'contracts_before_delete', 'contracts_after_delete');
    var $module_name = 'ksf_FA_CRM_Contracts';
    var $version = '1.0.0';
    function __construct() {
        parent::__construct();
        $this->registerWorkflowType('contracts', 'ksf_fa_crm_contracts');
    }
    function install_tabs($app) { }
    function install_options($app) { }
    function install_access() {
        $security_sections[SS_KSF_CRM] = _("CRM Management");
        $security_areas['SA_KSF_CRM_CONTRACTS_VIEW'] = array(SA_KSF_CRM_CONTRACTS_VIEW, _("View CRM contracts"));
        $security_areas['SA_KSF_CRM_CONTRACTS_MANAGE'] = array(SA_KSF_CRM_CONTRACTS_MANAGE, _("Manage CRM contracts"));
        $security_areas['SA_KSF_CRM_CONTRACTS_ADMIN'] = array(SA_KSF_CRM_CONTRACTS_ADMIN, _("Administer CRM contracts"));
        return array($security_areas, $security_sections);
    }
    function activate_extension($company, $check_only = true) {
        if ($check_only) { return true; }
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
        $this->update_databases($company, array(
            '0_ksf_crm_contracts.sql' => array('ksf_crm_contracts'),
        ), false);
        $this->registerWorkflowType('contracts', 'ksf_fa_crm_contracts');
        return true;
    }
    private function ensure_composer_dependencies() {
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
    }
    public function getModuleConstants(&$data, $opts = null) {
        $data['constants'] = array(
            'SS_KSF_CRM' => SS_KSF_CRM,
            'SA_KSF_CRM_CONTRACTS_VIEW' => SA_KSF_CRM_CONTRACTS_VIEW,
            'SA_KSF_CRM_CONTRACTS_MANAGE' => SA_KSF_CRM_CONTRACTS_MANAGE,
            'SA_KSF_CRM_CONTRACTS_ADMIN' => SA_KSF_CRM_CONTRACTS_ADMIN,
        );
        return true;
    }
    public function getModuleCapabilities(&$data, $opts = null) {
        $data['capabilities'] = self::RESPONDERS;
        return true;
    }
    public function hasCapability(&$data, $opts) {
        $capability = is_array($opts) && isset($opts['capability']) ? $opts['capability'] : null;
        if ($capability === null && isset($data['capability'])) { $capability = $data['capability']; }
        $data['has_capability'] = in_array($capability, self::RESPONDERS, true);
        return $data['has_capability'];
    }
    public function respondToCapabilityRequest(&$data, $opts = null) {
        $request = is_array($opts) && isset($opts['request']) ? $opts['request'] : (isset($data['request']) ? $data['request'] : 'capabilities');
        $data['request'] = $request;
        $data['module'] = $this->module_name;
        if (strpos($request, 'has:') === 0) { return $this->hasCapability($data, array('capability' => substr($request, 4))); }
        switch ($request) {
            case 'capabilities': return $this->getModuleCapabilities($data, $opts);
            case 'constants': return $this->getModuleConstants($data, $opts);
            default: $data['error'] = 'Unknown request type: ' . $request; return null;
        }
    }
    public function RELATED_TO_FIELDS(&$data, $opts = null) {
        if (!isset($data['module']) || !is_string($data['module'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[module]'; return null; }
        if (!isset($data['type']) || !is_string($data['type'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[type]'; return null; }
        if ($data['type'] !== 'ksf_crm_contract') { return null; }
        if (!isset($data['fields']) || !is_array($data['fields'])) { $data['fields'] = array(); }
        $data['fields'] = array_merge($data['fields'], array(
            'contract_id' => _('Contract ID'),
            'title' => _('Title'),
            'party_type' => _('Party Type'),
            'party_id' => _('Party'),
            'contract_type' => _('Contract Type'),
            'start_date' => _('Start Date'),
            'end_date' => _('End Date'),
            'renewal_date' => _('Renewal Date'),
            'value' => _('Value'),
            'status' => _('Status'),
        ));
        return null;
    }
    public function CRM_CONTRACTS_RESOLVE(&$data, $opts = null) {
        if (!isset($data['contract_id']) || !is_numeric($data['contract_id'])) { $data['error'] = 'CRM_CONTRACTS_RESOLVE requires data[contract_id]'; return null; }
        if (!isset($data['dto']) || !$data['dto'] instanceof RelatedRecordDto) { $data['error'] = 'CRM_CONTRACTS_RESOLVE requires data[dto] as RelatedRecordDto'; return null; }
        $service = new \Ksfraser\FrontAccounting\CRM\Contracts\Service\ContractsService();
        $data['result'] = $service->resolveById((int) $data['contract_id'], $data['dto']);
        return null;
    }
    public function CRM_CONTRACTS_FIELDS(&$data, $opts = null) {
        $data['fields'] = array(
            'contract_id' => _('Contract ID'),
            'title' => _('Title'),
            'party_type' => _('Party Type'),
            'party_id' => _('Party'),
            'contract_type' => _('Contract Type'),
            'start_date' => _('Start Date'),
            'end_date' => _('End Date'),
            'renewal_date' => _('Renewal Date'),
            'value' => _('Value'),
            'status' => _('Status'),
        );
        return null;
    }
    public function CRM_CONTRACTS_LIST(&$data, $opts = null) {
        $service = new \Ksfraser\FrontAccounting\CRM\Contracts\Service\ContractsService();
        $data['result'] = $service->listAll();
        return null;
    }
    public function authorize(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'contracts') {
            return null;
        }
        if (!isset($data['action'])) {
            return null;
        }
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $action = (string) $data['action'];
        $resId  = isset($data['resource_id']) ? (int) $data['resource_id'] : null;
        if ($userId <= 0) {
            return null;
        }
        $this->logRbacCheck($userId, $action, 'contracts', $resId);
        if ($action === 'create') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_MANAGE');
        }
        if ($resId !== null) {
            return $this->checkRecordAccess($userId, $action, $resId);
        }
        if ($action === 'view' || $action === 'list') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_MANAGE');
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_ADMIN');
        }
        return null;
    }
    private function checkRecordAccess(int $userId, string $action, int $recordId) {
        global $db;
        if (!$db) {
            return null;
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_ADMIN');
        }
        $row = db_fetch_assoc(db_query(
            "SELECT owned_by_person_id FROM " . TB_PREF . "ksf_crm_contracts
             WHERE id = " . (int)$recordId,
            'Cannot read contract'
        ));
        if (!$row) {
            if ($action === 'delete') {
                return $this->userHasArea('SA_KSF_CRM_CONTRACTS_ADMIN');
            }
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_VIEW');
        }
        $ownerPersonId = $row['owned_by_person_id'] ?? null;
        if ($ownerPersonId && $ownerPersonId === $userId) {
            if ($action === 'view' || $action === 'edit') {
                return $this->userHasArea('SA_KSF_CRM_CONTRACTS_VIEW') ||
                       $this->userHasArea('SA_KSF_CRM_CONTRACTS_MANAGE');
            }
        }
        if ($action === 'view') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_CONTRACTS_MANAGE');
        }
        return null;
    }
    private function userHasArea(string $area): bool {
        return function_exists('can_access') && can_access($area);
    }
    private function logRbacCheck(int $userId, string $action, string $module, ?int $recordId) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'RBAC check: ' . $action . ' on ' . $module . ' for user ' . $userId,
            'context'  => array(
                'action'      => $action,
                'module'      => $module,
                'record_id'   => $recordId,
                'user_id'     => $userId,
            ),
            'user_id'  => $userId,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
    public function contracts_before_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'contracts') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('contracts', 'before_save', $payload);
        $this->logContractsAction('contracts_before_save', $data);
        return null;
    }
    public function contracts_after_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'contracts') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('contracts', 'after_save', $payload);
        $this->logContractsAction('contracts_after_save', $data);
        return null;
    }
    public function contracts_before_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'contracts') {
            return null;
        }
        $this->fireWorkflowHook('contracts', 'before_delete', $data);
        $this->logContractsAction('contracts_before_delete', $data);
        return null;
    }
    public function contracts_after_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'contracts') {
            return null;
        }
        $this->fireWorkflowHook('contracts', 'after_delete', $data);
        $this->logContractsAction('contracts_after_delete', $data);
        return null;
    }
    private function logContractsAction(string $action, array $data) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'Contracts action: ' . $action,
            'context'  => $data,
            'user_id'  => isset($data['user_id']) ? (int) $data['user_id'] : 0,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
}
