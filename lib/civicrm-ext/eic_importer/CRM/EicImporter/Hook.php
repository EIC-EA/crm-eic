<?php

use CRM_EicImporter_ExtensionUtil as E;

/**
 * Invokes hook_civicrm_eic_importer_helpers.
 *
 * Implementations receive `&$helpers`, an array of:
 *   ['class' => 'Some\Helper', 'label' => E::ts('Label'), 'name' => 'Unique_Name']
 */
class CRM_EicImporter_Hook {

  /**
   * Collect the registered helpers, keyed by their name.
   *
   * @return array<string, array{class: string, label: string, name: string}>
   */
  public static function getHelpers(): array {
    $helpers = [];
    $null = NULL;
    CRM_Utils_Hook::singleton()->invoke(
      ['helpers'],
      $helpers,
      $null, $null, $null, $null, $null,
      'civicrm_eic_importer_helpers'
    );

    $byName = [];
    foreach ($helpers as $helper) {
      if (empty($helper['name']) || empty($helper['class'])) {
        continue;
      }
      $byName[$helper['name']] = $helper;
    }
    return $byName;
  }

}
