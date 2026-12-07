<?php

declare(strict_types=1);

namespace Civi\EicCalculatedFields;

class DaysSinceLastChange {
  private const ACTIVITY_TYPE_ID_CHANGE_CASE_STATUS = 16;
  private const CASE_TYPE_ID_SERVICE_REQUEST_EIC_VENTUREMATCH = 16;

  public static function calculate() {
    $vmCases = self::getVentureMatchCases();
    foreach ($vmCases as $case) {
      self::calculateDaysSinceLastChange($case);
    }
  }

  private static function getVentureMatchCases() {
    return \Civi\Api4\CiviCase::get(FALSE)
      ->addSelect('id', 'end_date')
      ->addWhere('case_type_id', '=', self::CASE_TYPE_ID_SERVICE_REQUEST_EIC_VENTUREMATCH)
      ->execute();
  }

  private static function calculateDaysSinceLastChange($case) {
    // get most recent case status change
    $sql = "
      select
        a.activity_date_time
      from
        civicrm_case_activity ca
      inner join
        civicrm_activity a on ca.activity_id = a.id
      where
        a.activity_type_id = %1
      and
        ca.case_id = %2
      order by
        a.activity_date_time desc
      limit
        0,1
    ";
    $sqlParams = [
      1 => [self::ACTIVITY_TYPE_ID_CHANGE_CASE_STATUS, 'Integer'],
      2 => [$case['id'], 'Integer'],
    ];
    $dao = \CRM_Core_DAO::executeQuery($sql, $sqlParams);
    if (!$dao->fetch()) {
      return;
    }

    $referenceDate = $case['end_date'] ?? date('Y-m-d');

    $daysSinceLastChange = (strtotime($referenceDate) - strtotime($dao->activity_date_time)) / (60 * 60 * 24);
    echo "CASE " . $case['id'] . ": " . $daysSinceLastChange . " day(s)\n";
  }
}