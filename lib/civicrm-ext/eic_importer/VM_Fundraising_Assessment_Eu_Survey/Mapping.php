<?php

declare(strict_types=1);

namespace Civi\EicImporter\VmFundraisingAssessmentEuSurvey;

/**
 * Helper for eic_importer: VM Fundraising Assessment EU Survey mapping.
 *
 * Renames the item's headers so that the next helpers in the chain
 * (see Helper) find the keys they expect.
 */
class Mapping implements \CRM_EicImporter_HelperInterface {

  /**
   * Source header => target header.
   */
  protected const HEADERS = [
    'Organisation PIC number' => 'PIC',
    'Company Name:' => 'Company Name',
    "Founder's Primary Contact Email:" => "Founder's Primary Contact Email",
    'Founders primary contact phone number:' => 'Founders primary contact phone number',
    'EIC project number (under most recent EIC programme, if funded under several)' => 'Project Number',
    'EIC project acronym (under most recent EIC programme, if funded under several)' => 'Project acronym',
  ];

  /**
   * @param array $params
   *   The item, modified in place.
   *
   * @return array
   *   The renamed headers: [source => target].
   */
  public function processItem(&$params) {
    $renamed = [];
    foreach (self::HEADERS as $from => $to) {
      if (!array_key_exists($from, $params)) {
        continue;
      }
      $params[$to] = $params[$from];
      unset($params[$from]);
      $renamed[$from] = $to;
    }
    return $renamed;
  }

}
