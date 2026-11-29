<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects
require_once 'eic_importer.civix.php';
// phpcs:enable

use CRM_EicImporter_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 */
function eic_importer_civicrm_config(\CRM_Core_Config $config): void {
  _eic_importer_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 */
function eic_importer_civicrm_install(): void {
  _eic_importer_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 */
function eic_importer_civicrm_enable(): void {
  _eic_importer_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_eic_importer_helpers().
 *
 * Registers the helpers bundled with this extension.
 *
 * @param array $helpers
 *   Each entry: ['class' => string, 'label' => string, 'name' => string].
 */
function eic_importer_civicrm_eic_importer_helpers(array &$helpers): void {
  $helpers[] = [
    'class' => \Civi\EicImporter\VmFundraisingAssessmentEuSurvey\Mapping::class,
    'label' => E::ts('VentureMatch Fundraising Assessment EU Survey: header mapping'),
    'name' => 'VM_Fundraising_Assessment_Eu_Survey_Mapping',
  ];
  $helpers[] = [
    'class' => \Civi\EicImporter\VmFundraisingAssessmentEuSurvey\Helper::class,
    'label' => E::ts('VentureMatch Fundraising Assessment EU Survey'),
    'name' => 'VM_Fundraising_Assessment_Eu_Survey',
  ];
}
