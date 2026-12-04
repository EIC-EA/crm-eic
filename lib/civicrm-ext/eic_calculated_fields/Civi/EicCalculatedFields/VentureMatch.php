<?php

declare(strict_types=1);

namespace Civi\EicCalculatedFields;

class VentureMatch {
  private const SCORE_THRESHOLD = 13;
  private const CASE_TYPE_SERVICE_REQUEST_EIC_VENTUREMATCH = 16;
  private const CASE_STATUS_Investors_Outreach = 12;
  private const ACTIVITY_CASE_STATUS_CHANGE = 16;

  /**
   * @param int $contactId
   * @param int|null $score
   *
   * @return void
   *
   * Set the case status to "Investors Outreach" if the score is above the threshold or if this is a fast track.
   */
  public static function updateCaseStatus(int $contactId, ?int $score): void {
    $statusChangeReason = '';

    if (self::isScoreAboveThreshold($score)) {
      $statusChangeReason = 'Readiness score > ' . self::SCORE_THRESHOLD;
    }
    elseif (self::isFastTrack($contactId)) {
      $statusChangeReason = 'Fast track';
    }

    if (empty($statusChangeReason)) {
      return;
    }

    // get the ID's of the case status "closed"
    $statusesClosed = [];
    $optionValues = \Civi\Api4\OptionValue::get(FALSE)
      ->addWhere('option_group_id:name', '=', 'case_status')
      ->addWhere('grouping', '=', 'Closed')
      ->execute();
    foreach ($optionValues as $optionValue) {
      $statusesClosed[] = $optionValue['value'];
    }

    // get the opened cases of type "Service Request - EIC VentureMatch" for this contact
    $caseContacts = \Civi\Api4\CaseContact::get(FALSE)
      ->addSelect('case_id')
      ->addWhere('contact_id', '=', $contactId)
      ->addWhere('case_id.case_type_id', '=', self::CASE_TYPE_SERVICE_REQUEST_EIC_VENTUREMATCH)
      ->addWhere('case_id.status_id', 'NOT IN', $statusesClosed)
      ->addWhere('case_id.status_id', '<>', self::CASE_STATUS_Investors_Outreach)
      ->execute();
    foreach ($caseContacts as $caseContact) {
      // change the case status to "Investors Outreach"
      \Civi\Api4\CiviCase::update(FALSE)
        ->addValue('status_id', self::CASE_STATUS_Investors_Outreach)
        ->addWhere('id', '=', $caseContact['case_id'])
        ->execute();

      // create an activity
      \Civi\Api4\Activity::create(FALSE)
        ->addValue('subject', 'Automatic status update: ' . $statusChangeReason)
        ->addValue('activity_type_id', self::ACTIVITY_CASE_STATUS_CHANGE)
        ->addValue('source_contact_id', $contactId)
        ->addValue('target_contact_id', $contactId)
        ->addValue('case_id', $caseContact['case_id'])
        ->execute();
    }
  }

  private static function isScoreAboveThreshold(?int $score): bool {
    if ($score === NULL) {
      return FALSE;
    }

    if ($score > self::SCORE_THRESHOLD) {
      return TRUE;
    }

    return FALSE;
  }

  private static function isFastTrack(int $contactId): bool {
    $contact = \Civi\Api4\Contact::get(FALSE)
      ->addSelect('VentureMatch_Fields.Capacity:name')
      ->addWhere('id', '=', $contactId)
      ->execute()
      ->first();
    if ($contact && $contact['VentureMatch_Fields.Capacity:name'] == 'Fast_Track') {
      return TRUE;
    }

    return FALSE;
  }
}

