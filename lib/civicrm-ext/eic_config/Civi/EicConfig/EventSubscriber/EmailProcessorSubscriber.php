<?php
declare(strict_types = 1);

namespace Civi\EicConfig\EventSubscriber;

use Civi\Api4\Contact;
use Civi\Api4\Email;
use Civi\Api4\Relationship;
use Civi\Core\Service\AutoSubscriber;

final class EmailProcessorSubscriber extends AutoSubscriber {

  public static function getSubscribedEvents(): array {
    return ['&hook_civicrm_emailProcessor' => 'onEmailProcessor'];
  }

  /**
   * @param array<string, mixed> $params
   * @param array<string, mixed> $result
   *
   * @throws \CRM_Core_Exception
   */
  public function onEmailProcessor(
    string $type,
    array $params,
    object $mail,
    array $result,
    ?string $action = NULL,
    int|string|null $mailSettingId = NULL
  ): void {
    if ('activity' !== $type) {
      return;
    }

    $individualContactId = $params['source_contact_id'];
    if (!is_numeric($individualContactId)) {
      return;
    }

    $individualContactId = (int) $individualContactId;

    $domain = $this->getPrimaryEmailAddressDomain((int) $individualContactId);
    if (NULL === $domain) {
      return;
    }

    $organizationContactId = $this->getOrganizationId($domain);
    if (NULL === $organizationContactId) {
      return;
    }

    if (!$this->existsRelationship($individualContactId, $organizationContactId)) {
      // We use save instead of create just in case there's already an inactive EIC_AutoLinked_To relationship.
      Relationship::save(FALSE)
        ->setRecords([
          [
            'contact_id_a' => $individualContactId,
            'contact_id_b' => $organizationContactId,
            'relationship_type_id:name' => 'EIC_AutoLinked_To',
            'is_active' => TRUE,
            'end_date' => NULL,
          ],
        ])
        ->setMatch(['contact_id_a', 'contact_id_b', 'relationship_type_id'])
        ->execute();
    }
  }

  private function existsRelationship(int $individualContactId, int $organizationContactId): bool {
    return NULL !== Relationship::get(FALSE)
        ->addSelect('id')
        ->addClause('OR', [
          ['AND', [['contact_id_a', '=', $individualContactId], ['contact_id_b', '=', $organizationContactId]]],
          ['AND', [['contact_id_a', '=', $organizationContactId], ['contact_id_b', '=', $individualContactId]]],
        ])
        ->addWhere('is_active', '=', TRUE)
        ->setLimit(1)
        ->execute()
        ->first();
  }

  /**
   * @param string $domain
   *
   * @return int|null
   *   Contact id of organization that has an email address with the given
   *   domain. NULL, if there's no or more than one matching organization.
   *
   * @throws \CRM_Core_Exception
   */
  private function getOrganizationId(string $domain): ?int {
    $contactIds = Email::get(FALSE)
      ->addSelect('contact_id')
      ->addJoin('Contact AS contact', 'INNER', NULL,
        ['contact.id', '=', 'contact_id'],
        ['contact.contact_type', '=', '"Organization"']
      )
      ->addWhere('email', 'LIKE', '%@' . $domain)
      ->addGroupBy('contact_id')
      ->setLimit(2)
      ->execute()
      ->column('contact_id');

    return count($contactIds) === 1 ? $contactIds[0] : NULL;
  }

  private function getPrimaryEmailAddressDomain(int $contactId): ?string {
    $emailAddress = Contact::get(FALSE)
      ->addSelect('email_primary.email')
      ->addWhere('id', '=', $contactId)
      ->execute()
      ->single()['email_primary.email'];

    if (NULL === $emailAddress) {
      return NULL;
    }

    [$localPart, $domain] = explode('@', $emailAddress);

    return $domain;
  }

}
