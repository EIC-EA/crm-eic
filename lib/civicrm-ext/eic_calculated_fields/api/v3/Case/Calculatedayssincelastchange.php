<?php
use CRM_EicCalculatedFields_ExtensionUtil as E;

function _civicrm_api3_case_Calculatedayssincelastchange_spec(&$spec) {
}

function civicrm_api3_case_Calculatedayssincelastchange($params) {

  return civicrm_api3_create_success('OK', $params, 'Case', 'Calculatedayssincelastchange');
}
