<?php

declare(strict_types=1);

namespace Civi\EicImporter\VmFundraisingAssessmentEuSurvey;

use Civi\Api4\Contact;
use Civi\Api4\Email;
use Civi\Api4\Phone;
use Civi\Api4\Relationship;

/**
 * Helper for eic_importer: VM Fundraising Assessment EU Survey.
 *
 * Per item:
 *  - "PIC": matched against Organisation identifiers / PIC. When no
 *    organisation matches, a new one is created.
 *  - "Company Name": used as the organisation name only when it is created.
 *  - "Founder's Primary Contact Email": finds (or creates) the founder and
 *    links them to the organisation with the "Founder is" relationship.
 *  - "Founders primary contact phone number": phone of that founder.
 */
class Helper implements \CRM_EicImporter_HelperInterface {

  protected const CUSTOM_GROUP_ORG_IDS = 'EIC_Organisation_identifiers';

  /** Relationship type (Individual -> Organization); reads "Founder is" from the organisation. */
  protected const RELATIONSHIP_A_B = 'Founder of';

  /**
   * @param array $params
   *   Keys: 'PIC', 'Company Name'.
   *
   * @return array
   *   ['status' => 'matched'|'created', 'contact_id' => int]
   *
   * @throws \CRM_Core_Exception
   */
  public function processItem(&$params) {
    $pic = trim((string) ($params['PIC'] ?? ''));
    $companyName = trim((string) ($params['Company Name'] ?? ''));

    if ($pic === '') {
      throw new \CRM_Core_Exception('PIC is required.');
    }

    $picField = self::CUSTOM_GROUP_ORG_IDS . '.PIC';

    $existing = Contact::get(FALSE)
      ->addSelect('id')
      ->addWhere('contact_type', '=', 'Organization')
      ->addWhere($picField, '=', $pic)
      ->addWhere('is_deleted', '=', FALSE)
      ->setLimit(1)
      ->execute()
      ->first();

    if ($existing) {
      $orgId = (int) $existing['id'];
      $orgStatus = 'matched';
    }
    else {
      if ($companyName === '') {
        throw new \CRM_Core_Exception("No organisation matches PIC {$pic} and Company Name is empty, cannot create it.");
      }
      $created = Contact::create(FALSE)
        ->addValue('contact_type', 'Organization')
        ->addValue('organization_name', $companyName)
        ->addValue($picField, $pic)
        ->execute()
        ->first();
      $orgId = (int) $created['id'];
      $orgStatus = 'created';
    }

    // Expose the organisation to the next helpers in the chain.
    $params['contact_id'] = $orgId;
    $result = ['status' => $orgStatus, 'contact_id' => $orgId];

    $email = trim((string) ($params["Founder's Primary Contact Email"] ?? ''));
    if ($email !== '') {
      $phone = trim((string) ($params['Founders primary contact phone number'] ?? ''));
      $founder = $this->processFounder($orgId, $email, $phone);
      $params['founder_contact_id'] = $founder['contact_id'];
      $result['founder'] = $founder;
    }

    return $result;
  }

  /**
   * Find or create the founder by email, add the phone, and link the founder
   * to the organisation with the "Founder is" relationship.
   *
   * @return array
   *   ['status' => 'matched'|'created', 'contact_id' => int,
   *    'phone' => 'added'|'existing'|'none', 'relationship' => 'created'|'existing']
   *
   * @throws \CRM_Core_Exception
   */
  protected function processFounder(int $orgId, string $email, string $phone): array {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      throw new \CRM_Core_Exception("Invalid founder email: {$email}");
    }

    $founderId = Email::get(FALSE)
      ->addSelect('contact_id')
      ->addJoin('Contact AS contact', 'INNER')
      ->addWhere('email', '=', $email)
      ->addWhere('contact.contact_type', '=', 'Individual')
      ->addWhere('contact.is_deleted', '=', FALSE)
      ->addOrderBy('is_primary', 'DESC')
      ->addOrderBy('contact_id', 'ASC')
      ->setLimit(1)
      ->execute()
      ->first()['contact_id'] ?? NULL;

    if ($founderId) {
      $status = 'matched';
    }
    else {
      $founderId = (int) Contact::create(FALSE)
        ->addValue('contact_type', 'Individual')
        ->execute()
        ->first()['id'];
      Email::create(FALSE)
        ->addValue('contact_id', $founderId)
        ->addValue('email', $email)
        ->addValue('is_primary', TRUE)
        ->addValue('location_type_id:name', 'Work')
        ->execute();
      $status = 'created';
    }
    $founderId = (int) $founderId;

    $phoneStatus = 'none';
    if ($phone !== '') {
      $hasPhone = Phone::get(FALSE)
        ->addWhere('contact_id', '=', $founderId)
        ->addWhere('phone', '=', $phone)
        ->selectRowCount()
        ->execute()
        ->count();
      if ($hasPhone) {
        $phoneStatus = 'existing';
      }
      else {
        Phone::create(FALSE)
          ->addValue('contact_id', $founderId)
          ->addValue('phone', $phone)
          ->addValue('location_type_id:name', 'Work')
          ->addValue('phone_type_id:name', 'Phone')
          ->execute();
        $phoneStatus = 'added';
      }
    }

    // Individual (A) is "Founder of" the Organization (B); seen from the
    // organisation the relationship reads "Founder is".
    $relationshipExists = Relationship::get(FALSE)
      ->addWhere('relationship_type_id:name_a_b', '=', self::RELATIONSHIP_A_B)
      ->addWhere('contact_id_a', '=', $founderId)
      ->addWhere('contact_id_b', '=', $orgId)
      ->selectRowCount()
      ->execute()
      ->count();
    if ($relationshipExists) {
      $relationship = 'existing';
    }
    else {
      Relationship::create(FALSE)
        ->addValue('relationship_type_id:name', self::RELATIONSHIP_A_B)
        ->addValue('contact_id_a', $founderId)
        ->addValue('contact_id_b', $orgId)
        ->addValue('is_active', TRUE)
        ->execute();
      $relationship = 'created';
    }

    return [
      'status' => $status,
      'contact_id' => $founderId,
      'phone' => $phoneStatus,
      'relationship' => $relationship,
    ];
  }

}
