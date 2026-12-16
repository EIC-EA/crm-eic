<?php

declare(strict_types=1);

namespace Civi\EicImporter\VmFundraisingAssessmentEuSurvey;

use Civi\Api4\Activity;
use Civi\Api4\CaseContact;
use Civi\Api4\CustomField;
use Civi\Api4\Contact;
use Civi\Api4\Email;
use Civi\Api4\OptionValue;
use Civi\Api4\Phone;
use Civi\Api4\Relationship;
use Civi\Api4\Website;

/**
 * Helper for eic_importer: VM Fundraising Assessment EU Survey.
 *
 * See SPECS.md in this folder. Expected item keys (after the Mapping helper):
 * PIC, Company Name, Project Number, Project acronym, the founder email and
 * phone, the company URLs, the EIC_Fundraising_Assessment answers, and the
 * "How did you learn about Venture Match?" / "Other - please specify:" /
 * "Creation date" answers. Header matching ignores case, surrounding spaces
 * and a trailing colon.
 */
class Helper implements \CRM_EicImporter_HelperInterface {

  protected const CUSTOM_GROUP_ORG_IDS = 'EIC_Organisation_identifiers';
  /** Contact subtype given to organisations created by this helper. */
  protected const ORG_SUBTYPE = 'EIC_Organisation';
  protected const GROUP_PROJECT = 'EIC_Horizon_Europe_Project_information';
  protected const GROUP_ASSESSMENT = 'EIC_Fundraising_Assessment';
  protected const GROUP_CASE_AWARDEE = 'EIC_Awardee_information';
  protected const GROUP_CASE_VM = 'eic_sr_venturematch_data';

  protected const ACTIVITY_TYPE_PROJECT = 'EIC_Awardee_Project';
  protected const CASE_TYPE = 'eic_sr_venturematch';
  protected const CASE_SUBJECT = 'Service Request - EIC VentureMatch';
  protected const CASE_STATUS_TARGET = 'Calibration';
  protected const CASE_STATUS_TO_CALIBRATE = ['Requested', 'Waiting EU Survey answer'];

  /** Relationship type (Individual -> Organization); reads "Founder is" from the organisation. */
  protected const RELATIONSHIP_A_B = 'EIC_Founder_Of';

  /**
   * Survey header => [kind, custom field in EIC_Fundraising_Assessment].
   * Kinds: option, money, int, bool, text, link, date, options (multi).
   */
  protected const ASSESSMENT_FIELDS = [
    'Primary Sector/Industry Cluster' => ['option', 'Primary_Sector_Cluster'],
    'Current Fundraising Round (e.g., Pre-Seed, Seed, Series A)' => ['option', 'Current_Fundraising_Round'],
    'Amount Currently Raising (in currency, e.g., €500k) or Next Raise Planned Amount' => ['money', 'Amount_Currently_Raising'],
    'Current Runway (in months)' => ['int', 'Current_Runway_Months'],
    'Have you raised capital before?' => ['bool', 'Raised_Capital_Before'],
    'List Current Key Investors (VCs, Angels, Corporate VCs, etc.) SEPARATE with "," please.' => ['text', 'Current_Key_Investors'],
    'Total Amount Raised to Date (in currency)' => ['money', 'Total_Amount_Raised'],
    'Target Close Date for Current Round' => ['date', 'Target_Close_Date'],
    'Intended Use of Funds for the Current Raise (Brief Summary)' => ['text', 'Intended_Use_Of_Funds'],
    'Link to Pitchdeck (Please make sure it is accessible)' => ['link', 'Link_Pitchdeck'],
    'Existing Materials: Financial Model Link' => ['link', 'Link_Financial_Model'],
    'Existing Materials: Data Room Link (if applicable)' => ['link', 'Link_Data_Room'],
    'Multiple Choice Question' => ['options', 'Priorities'],
    'Dealroom Profile Link or Dealroom Company ID (if available)' => ['text', 'Dealroom_Profile'],
    'Country of Incorporation/Primary Operation' => ['text', 'Country_Of_Incorporation'],
  ];

  /** Normalised header => value of the current item. */
  protected array $item = [];

  /** Warnings collected while processing the current item. */
  protected array $warnings = [];

  /** @var array<string, array> Option lookups cache. */
  protected array $optionCache = [];

  /** PIC of the current item, used as log prefix. */
  protected string $logPic = '';

  /**
   * Log one step of the import on the Civi log channel "eic_importer",
   * prefixed by the PIC so the operations of one item can be followed with a
   * grep.
   *
   * Placeholders are interpolated here because the Drupal writer used with
   * userFrameworkLogging does not fill PSR-3 placeholders (it dumps the
   * context as a print_r array).
   *
   * @param string $message
   *   Message, may contain {placeholders} filled from $context.
   * @param array $context
   * @param string $level
   *   PSR-3 level: debug, info, warning, error.
   */
  protected function log(string $message, array $context = [], string $level = 'info'): void {
    $replace = [];
    foreach ($context as $key => $value) {
      $replace['{' . $key . '}'] = is_scalar($value) || $value === NULL || $value instanceof \Stringable
        ? (string) $value
        : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $message = strtr('[VM survey PIC ' . $this->logPic . '] ' . $message, $replace);
    \Civi::log('eic_importer')->$level($message);
  }

  /**
   * @param array $params
   *
   * @return array
   *   Outcome per part: organisation, project, case, founder, website,
   *   social, assessment and warnings.
   *
   * @throws \CRM_Core_Exception
   */
  public function processItem(&$params) {
    $this->item = [];
    foreach ($params as $header => $value) {
      $this->item[self::normalise((string) $header)] = is_scalar($value) ? trim((string) $value) : '';
    }
    $this->warnings = [];

    $pic = $this->value('PIC');
    $this->logPic = $pic !== '' ? $pic : '(empty)';
    $this->log('Start item (company "{company}", project "{project}")', [
      'company' => $this->value('Company Name'),
      'project' => $this->value('Project Number'),
    ]);
    if ($pic === '') {
      $this->log('Rejected: PIC is required', [], 'error');
      throw new \CRM_Core_Exception('PIC is required.');
    }

    $result = [];

    try {
      // 1. Organisation.
      $this->log('Step 1/7 organisation');
      $org = $this->processOrganisation($pic, $this->value('Company Name'));
      $orgId = $org['contact_id'];
      $params['contact_id'] = $orgId;
      $result['organisation'] = $org;

      // 2. Project.
      $project = NULL;
      $projectNumber = $this->value('Project Number');
      if ($projectNumber !== '') {
        $this->log('Step 2/7 project {number}', ['number' => $projectNumber]);
        $project = $this->processProject($orgId, $projectNumber, $this->value('Project acronym'));
        $params['project_id'] = $project['activity_id'];
        $result['project'] = $project;
      }
      else {
        $this->log('Step 2/7 project: skipped, no Project Number');
      }

      // 3. Service request case.
      $this->log('Step 3/7 service request case');
      $case = $this->processCase($orgId, $pic, $projectNumber, $project);
      $params['case_id'] = $case['case_id'];
      $result['case'] = $case;

      // 4. Founder.
      $email = $this->value("Founder's Primary Contact Email");
      if ($email !== '') {
        $this->log('Step 4/7 founder {email}', ['email' => $email]);
        $founder = $this->processFounder($orgId, $case['case_id'], $email, $this->value('Founders primary contact phone number'));
        $params['founder_contact_id'] = $founder['contact_id'];
        $result['founder'] = $founder;
      }
      else {
        $this->log('Step 4/7 founder: skipped, no email');
      }

      // 5. Websites.
      $website = self::withHttps($this->value('Company Website URL'));
      if ($website !== '') {
        $result['website'] = $this->processWebsite($orgId, $website, 'Main', TRUE);
      }
      $linkedin = $this->value('Company LinkedIn Profile URL');
      if ($linkedin !== '') {
        $result['social'] = $this->processWebsite($orgId, $linkedin, 'Social', FALSE);
      }
      if ($website === '' && $linkedin === '') {
        $this->log('Step 5/7 websites: skipped, no URL');
      }

      // 6. Fundraising assessment answers on the organisation.
      $this->log('Step 6/7 fundraising assessment');
      $result['assessment'] = $this->processAssessment($orgId);

      // 7. Answers stored on the case.
      $this->log('Step 7/7 case answers');
      $result['case_answers'] = $this->processCaseAnswers($case['case_id']);

      $result['warnings'] = $this->warnings;
      foreach ($this->warnings as $warning) {
        $this->log('Warning: {warning}', ['warning' => $warning], 'warning');
      }
      $this->log('Done: organisation {org}, case {case}', ['org' => $orgId, 'case' => $case['case_id']]);
      return $result;
    }
    catch (\Throwable $e) {
      $this->log('Failed: {error} ({file}:{line})', [
        'error' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine(),
      ], 'error');
      throw $e;
    }
  }

  // ---------------------------------------------------------------------
  // Organisation
  // ---------------------------------------------------------------------

  /**
   * @return array ['status' => 'matched'|'created', 'contact_id' => int]
   */
  protected function processOrganisation(string $pic, string $companyName): array {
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
      $this->log('Organisation matched: contact {id}', ['id' => $existing['id']]);
      return ['status' => 'matched', 'contact_id' => (int) $existing['id']];
    }

    $this->log('No organisation with this PIC');
    if ($companyName === '') {
      throw new \CRM_Core_Exception("No organisation matches PIC {$pic} and Company Name is empty, cannot create it.");
    }
    $created = Contact::create(FALSE)
      ->addValue('contact_type', 'Organization')
      ->addValue('contact_sub_type', [self::ORG_SUBTYPE])
      ->addValue('organization_name', $companyName)
      ->addValue($picField, $pic)
      ->execute()
      ->first();
    $this->log('Organisation created: contact {id} "{name}" ({subtype})', [
      'id' => $created['id'],
      'name' => $companyName,
      'subtype' => self::ORG_SUBTYPE,
    ]);
    return ['status' => 'created', 'contact_id' => (int) $created['id']];
  }

  // ---------------------------------------------------------------------
  // Project
  // ---------------------------------------------------------------------

  /**
   * Find the newest EIC_Awardee_Project activity with this Project Number or
   * create one for the organisation.
   *
   * @return array ['status' => 'matched'|'created', 'activity_id' => int, ...project fields]
   */
  protected function processProject(int $orgId, string $number, string $acronym): array {
    $group = self::GROUP_PROJECT;
    $existing = Activity::get(FALSE)
      ->addSelect('id', "{$group}.Funding", "{$group}.Category", "{$group}.Funding_Type", "{$group}.Cut_Off_Date")
      ->addWhere('activity_type_id:name', '=', self::ACTIVITY_TYPE_PROJECT)
      ->addWhere("{$group}.Project_Number", '=', $number)
      ->addOrderBy('id', 'DESC')
      ->setLimit(1)
      ->execute()
      ->first();

    if ($existing) {
      $this->log('Project matched: activity {id}', ['id' => $existing['id']]);
      return [
        'status' => 'matched',
        'activity_id' => (int) $existing['id'],
        'funding' => $existing["{$group}.Funding"] ?? NULL,
        'category' => $existing["{$group}.Category"] ?? NULL,
        'funding_type' => $existing["{$group}.Funding_Type"] ?? NULL,
        'cut_off_date' => $existing["{$group}.Cut_Off_Date"] ?? NULL,
      ];
    }

    $create = Activity::create(FALSE)
      ->addValue('activity_type_id:name', self::ACTIVITY_TYPE_PROJECT)
      ->addValue('source_contact_id', $this->creatorId())
      ->addValue('target_contact_id', [$orgId])
      ->addValue('status_id:name', 'Completed')
      ->addValue('subject', $acronym !== '' ? $acronym : $number)
      ->addValue("{$group}.Project_Number", $number);
    if ($acronym !== '') {
      $create->addValue("{$group}.Project_Title", $acronym);
    }
    $created = $create->execute()->first();
    $this->log('Project created: activity {id}', ['id' => $created['id']]);

    return [
      'status' => 'created',
      'activity_id' => (int) $created['id'],
      'funding' => NULL,
      'category' => NULL,
      'funding_type' => NULL,
      'cut_off_date' => NULL,
    ];
  }

  // ---------------------------------------------------------------------
  // Case
  // ---------------------------------------------------------------------

  /**
   * Find the most recent open eic_sr_venturematch case of the organisation
   * (move it to Calibration when Requested / Waiting EU Survey answer), or
   * create it. Then update it with the project fields.
   *
   * @return array ['status' => 'matched'|'created', 'case_id' => int, 'case_status' => string]
   */
  protected function processCase(int $orgId, string $pic, string $projectNumber, ?array $project): array {
    $caseId = NULL;
    $status = NULL;

    $caseIds = CaseContact::get(FALSE)
      ->addSelect('case_id')
      ->addWhere('contact_id', '=', $orgId)
      ->execute()
      ->column('case_id');

    if ($caseIds) {
      $closed = OptionValue::get(FALSE)
        ->addSelect('name')
        ->addWhere('option_group_id:name', '=', 'case_status')
        ->addWhere('grouping', '=', 'Closed')
        ->execute()
        ->column('name');

      $cases = \Civi\Api4\CiviCase::get(FALSE)
        ->addSelect('id', 'status_id:name')
        ->addWhere('id', 'IN', $caseIds)
        ->addWhere('case_type_id:name', '=', self::CASE_TYPE)
        ->addWhere('is_deleted', '=', FALSE)
        ->addOrderBy('id', 'DESC')
        ->execute();
      foreach ($cases as $case) {
        if (!in_array($case['status_id:name'], $closed, TRUE)) {
          $caseId = (int) $case['id'];
          $status = $case['status_id:name'];
          break;
        }
      }
    }

    if ($caseId !== NULL) {
      $outcome = 'matched';
      $this->log('Case matched: case {id}, status "{status}"', ['id' => $caseId, 'status' => $status]);
      if (in_array($status, self::CASE_STATUS_TO_CALIBRATE, TRUE)) {
        \Civi\Api4\CiviCase::update(FALSE)
          ->addWhere('id', '=', $caseId)
          ->addValue('status_id:name', self::CASE_STATUS_TARGET)
          ->execute();
        $this->log('Case {id} status changed "{from}" -> "{to}"', [
          'id' => $caseId,
          'from' => $status,
          'to' => self::CASE_STATUS_TARGET,
        ]);
        $status = self::CASE_STATUS_TARGET;
      }
    }
    else {
      $this->log('No open {type} case for the organisation, creating it', ['type' => self::CASE_TYPE]);
      $create = \Civi\Api4\CiviCase::create(FALSE)
        ->addValue('case_type_id:name', self::CASE_TYPE)
        ->addValue('contact_id', [$orgId])
        ->addValue('creator_id', $this->creatorId())
        ->addValue('status_id:name', self::CASE_STATUS_TARGET)
        ->addValue('subject', self::CASE_SUBJECT)
        ->addValue(self::GROUP_CASE_AWARDEE . '.EIC_Title', self::CASE_SUBJECT)
        ->addValue(self::GROUP_CASE_AWARDEE . '.Organisation_PIC_number', $pic);
      // "Creation date" is the case open date.
      $creation = $this->parseDate($this->value('Creation date'));
      if ($creation !== NULL) {
        $create->addValue('start_date', $creation);
      }
      $caseId = (int) $create->execute()->first()['id'];
      $status = self::CASE_STATUS_TARGET;
      $outcome = 'created';
      $this->log('Case created: case {id}, status "{status}"', ['id' => $caseId, 'status' => $status]);
    }

    // Project fields.
    if ($projectNumber !== '') {
      $group = self::GROUP_CASE_AWARDEE;
      $values = [
        "{$group}.EIC_Project_ID" => $projectNumber,
        "{$group}.EIC_Project_Acronym" => $this->value('Project acronym'),
      ];
      if ($project) {
        $values["{$group}.EIC_Project_Activity"] = $project['activity_id'];
        $values["{$group}.Project_Funding"] = $project['funding'];
        $values["{$group}.Project_Category"] = $project['category'];
        $values["{$group}.Project_Funding_Type"] = $project['funding_type'];
        $values["{$group}.Project_Cut_Off_Date"] = $project['cut_off_date'];
      }
      $this->updateCase($caseId, $values);
    }

    return ['status' => $outcome, 'case_id' => $caseId, 'case_status' => $status];
  }

  /**
   * "How did you learn about Venture Match?" / "Other - please specify:".
   * The "Other" answer replaces the main answer when it is filled in.
   */
  protected function processCaseAnswers(int $caseId): array {
    $learn = $this->value('How did you learn about Venture Match?');
    $other = $this->value('Other - please specify:');
    $answer = $other !== '' ? $other : $learn;
    if ($answer === '') {
      $this->log('No "How did you learn" answer');
      return [];
    }
    $this->updateCase($caseId, [self::GROUP_CASE_VM . '.How_did_you_learn_about_Venture_Match_' => $answer]);
    return ['How_did_you_learn_about_Venture_Match_' => $answer];
  }

  /**
   * Update a case, ignoring NULL / empty values.
   */
  protected function updateCase(int $caseId, array $values): void {
    $values = array_filter($values, fn($v) => $v !== NULL && $v !== '');
    if (!$values) {
      $this->log('Case {id}: nothing to update', ['id' => $caseId], 'debug');
      return;
    }
    $update = \Civi\Api4\CiviCase::update(FALSE)->addWhere('id', '=', $caseId);
    foreach ($values as $field => $value) {
      $update->addValue($field, $value);
    }
    $update->execute();
    $this->log('Case {id} updated: {fields}', ['id' => $caseId, 'fields' => $values]);
  }

  // ---------------------------------------------------------------------
  // Founder
  // ---------------------------------------------------------------------

  /**
   * Find or create the founder by email, add the phone, and link the founder
   * to the organisation with the "Founder is" relationship, linked to the
   * case.
   *
   * @return array
   *   ['status' => 'matched'|'created', 'contact_id' => int,
   *    'phone' => 'added'|'existing'|'none',
   *    'relationship' => 'created'|'linked'|'existing']
   */
  protected function processFounder(int $orgId, int $caseId, string $email, string $phone): array {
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
      $this->log('Founder matched by email: contact {id}', ['id' => $founderId]);
    }
    else {
      $this->log('Founder not found, creating one');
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
      $this->log('Founder created: contact {id}', ['id' => $founderId]);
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
    $this->log('Founder {id} phone: {status}', ['id' => $founderId, 'status' => $phoneStatus]);

    // Individual (A) is "Founder of" the Organization (B); seen from the
    // organisation the relationship reads "Founder is". The relationship is
    // linked to the service request case.
    $relationship = $this->linkFounder($founderId, $orgId, $caseId);
    $this->log('Founder {id} relationship {type} with organisation {org} on case {case}: {status}', [
      'id' => $founderId,
      'type' => self::RELATIONSHIP_A_B,
      'org' => $orgId,
      'case' => $caseId,
      'status' => $relationship,
    ]);

    return [
      'status' => $status,
      'contact_id' => $founderId,
      'phone' => $phoneStatus,
      'relationship' => $relationship,
    ];
  }

  /**
   * Make sure an active founder relationship exists between the founder and
   * the organisation, linked to the case.
   *
   * - one already linked to this case: kept;
   * - one not linked to any case: linked to this case;
   * - otherwise (none, or only linked to other cases): created on this case.
   *
   * @return string 'existing'|'linked'|'created'
   */
  protected function linkFounder(int $founderId, int $orgId, int $caseId): string {
    $relationships = Relationship::get(FALSE)
      ->addSelect('id', 'case_id')
      // ":name" maps to name_a_b for relationship types; ":name_a_b" is not a
      // valid suffix and silently matches nothing.
      ->addWhere('relationship_type_id:name', '=', self::RELATIONSHIP_A_B)
      ->addWhere('contact_id_a', '=', $founderId)
      ->addWhere('contact_id_b', '=', $orgId)
      ->addWhere('is_active', '=', TRUE)
      ->addOrderBy('id', 'ASC')
      ->execute();

    $unlinked = NULL;
    foreach ($relationships as $rel) {
      if ((int) ($rel['case_id'] ?? 0) === $caseId) {
        return 'existing';
      }
      if (empty($rel['case_id']) && $unlinked === NULL) {
        $unlinked = (int) $rel['id'];
      }
    }

    if ($unlinked !== NULL) {
      Relationship::update(FALSE)
        ->addWhere('id', '=', $unlinked)
        ->addValue('case_id', $caseId)
        ->execute();
      $this->log('Founder relationship {rel} linked to case {case}', ['rel' => $unlinked, 'case' => $caseId]);
      return 'linked';
    }

    $this->log('Founder relationship not found, creating one between person {founder} and org {org} on case {case}', [
      'founder' => $founderId,
      'org' => $orgId,
      'case' => $caseId,
    ]);
    Relationship::create(FALSE)
      ->addValue('relationship_type_id:name', self::RELATIONSHIP_A_B)
      ->addValue('contact_id_a', $founderId)
      ->addValue('contact_id_b', $orgId)
      ->addValue('case_id', $caseId)
      ->addValue('is_active', TRUE)
      ->execute();
    return 'created';
  }

  // ---------------------------------------------------------------------
  // Websites
  // ---------------------------------------------------------------------

  /**
   * Find or create an organisation website of the given type.
   *
   * @param bool $replace
   *   When TRUE an existing website of this type with another URL is updated
   *   (one website of that type). When FALSE a new website is added.
   *
   * @return string 'existing'|'updated'|'created'
   */
  protected function processWebsite(int $orgId, string $url, string $type, bool $replace): string {
    $sites = Website::get(FALSE)
      ->addSelect('id', 'url')
      ->addWhere('contact_id', '=', $orgId)
      ->addWhere('website_type_id:name', '=', $type)
      ->addOrderBy('id', 'ASC')
      ->execute();

    foreach ($sites as $site) {
      if (strcasecmp(rtrim((string) $site['url'], '/'), rtrim($url, '/')) === 0) {
        $this->log('Step 5/7 website {type} {url}: already exists', ['type' => $type, 'url' => $url]);
        return 'existing';
      }
    }
    if ($replace && count($sites)) {
      Website::update(FALSE)
        ->addWhere('id', '=', $sites->first()['id'])
        ->addValue('url', $url)
        ->execute();
      $this->log('Step 5/7 website {type} updated to {url}', ['type' => $type, 'url' => $url]);
      return 'updated';
    }
    Website::create(FALSE)
      ->addValue('contact_id', $orgId)
      ->addValue('url', $url)
      ->addValue('website_type_id:name', $type)
      ->execute();
    $this->log('Step 5/7 website {type} created: {url}', ['type' => $type, 'url' => $url]);
    return 'created';
  }

  // ---------------------------------------------------------------------
  // Fundraising assessment
  // ---------------------------------------------------------------------

  /**
   * Write the survey answers into Organisation.EIC_Fundraising_Assessment.
   * Empty answers are not imported. Answers that cannot be understood are
   * skipped and reported in the warnings.
   *
   * @return array The values written, keyed by custom field.
   */
  protected function processAssessment(int $orgId): array {
    $values = [];
    foreach (self::ASSESSMENT_FIELDS as $header => [$kind, $field]) {
      $raw = $this->value($header);
      if ($raw === '') {
        continue;
      }
      $converted = $this->convert($kind, $field, $raw);
      if ($converted === NULL) {
        $this->warnings[] = "Cannot import '{$raw}' into " . self::GROUP_ASSESSMENT . ".{$field}";
        continue;
      }
      $values[self::GROUP_ASSESSMENT . '.' . $field] = $converted;
    }

    if ($values) {
      $update = Contact::update(FALSE)->addWhere('id', '=', $orgId);
      foreach ($values as $name => $value) {
        $update->addValue($name, $value);
      }
      $update->execute();
      $this->log('Organisation {id} assessment updated: {fields}', ['id' => $orgId, 'fields' => $values]);
    }
    else {
      $this->log('No assessment answer to import');
    }
    return $values;
  }

  /**
   * @return mixed NULL when the value cannot be converted.
   */
  protected function convert(string $kind, string $field, string $raw) {
    switch ($kind) {
      case 'money':
        return $this->parseMoney($raw);

      case 'int':
        return preg_match('/\d+/', $raw, $m) ? (int) $m[0] : NULL;

      case 'bool':
        $v = strtolower($raw);
        if (in_array($v, ['yes', 'y', 'true', '1'], TRUE)) {
          return TRUE;
        }
        return in_array($v, ['no', 'n', 'false', '0'], TRUE) ? FALSE : NULL;

      case 'date':
        return $this->parseDate($raw);

      case 'option':
        return $this->resolveOption($field, $raw);

      case 'options':
        $resolved = [];
        foreach (preg_split('/[;,\n]+/', $raw) as $part) {
          $part = trim($part);
          if ($part === '') {
            continue;
          }
          $value = $this->resolveOption($field, $part);
          if ($value === NULL) {
            $this->warnings[] = "Unknown option '{$part}' for " . self::GROUP_ASSESSMENT . ".{$field}";
            continue;
          }
          $resolved[] = $value;
        }
        return $resolved ?: NULL;

      case 'link':
      case 'text':
      default:
        return $raw;
    }
  }

  /**
   * Find an option value of a custom field from its value, name or label.
   */
  protected function resolveOption(string $field, string $text): ?string {
    if (!isset($this->optionCache[$field])) {
      $options = [];
      $customField = CustomField::get(FALSE)
        ->addSelect('option_group_id')
        ->addWhere('custom_group_id:name', '=', self::GROUP_ASSESSMENT)
        ->addWhere('name', '=', $field)
        ->execute()
        ->first();
      if ($customField && $customField['option_group_id']) {
        $options = OptionValue::get(FALSE)
          ->addSelect('value', 'name', 'label')
          ->addWhere('option_group_id', '=', $customField['option_group_id'])
          ->execute()
          ->getArrayCopy();
      }
      $this->optionCache[$field] = $options;
    }
    foreach ($this->optionCache[$field] as $option) {
      foreach (['value', 'label', 'name'] as $key) {
        if (isset($option[$key]) && strcasecmp(trim((string) $option[$key]), $text) === 0) {
          return (string) $option['value'];
        }
      }
    }
    return NULL;
  }

  // ---------------------------------------------------------------------
  // Utilities
  // ---------------------------------------------------------------------

  /**
   * Parse amounts such as "€500k", "1.5M", "1,200,000" or "250 000".
   */
  protected function parseMoney(string $raw): ?float {
    $s = strtolower(trim($raw));
    if (!preg_match('/(\d[\d\s.,]*)\s*(k|m|mm|mn|million|thousand)?\b/u', $s, $m)) {
      return NULL;
    }
    $number = preg_replace('/\s+/', '', $m[1]);
    $number = rtrim($number, '.,');
    if (preg_match('/^\d+,\d{1,2}$/', $number)) {
      // Decimal comma.
      $number = str_replace(',', '.', $number);
    }
    elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $number)) {
      // Dot thousands separator.
      $number = str_replace('.', '', $number);
    }
    else {
      $number = str_replace(',', '', $number);
    }
    if (!is_numeric($number)) {
      return NULL;
    }
    $factor = 1;
    switch ($m[2] ?? '') {
      case 'k':
      case 'thousand':
        $factor = 1000;
        break;

      case 'm':
      case 'mm':
      case 'mn':
      case 'million':
        $factor = 1000000;
        break;
    }
    return (float) $number * $factor;
  }

  /**
   * @return string|null Date as Y-m-d (or Y-m-d H:i:s when a time is given).
   */
  protected function parseDate(string $raw): ?string {
    $raw = trim($raw);
    if ($raw === '') {
      return NULL;
    }
    foreach (['Y-m-d H:i:s', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd.m.Y', 'd-m-Y'] as $format) {
      $date = \DateTime::createFromFormat('!' . $format, $raw);
      $errors = \DateTime::getLastErrors();
      if ($date && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
        return $date->format(str_contains($format, 'H') ? 'Y-m-d H:i:s' : 'Y-m-d');
      }
    }
    $time = strtotime($raw);
    return $time === FALSE ? NULL : date('Y-m-d', $time);
  }

  /**
   * Contact recorded as the creator / source of the created records.
   */
  protected function creatorId(): int {
    $id = (int) \CRM_Core_Session::getLoggedInContactID();
    return $id ?: (int) \CRM_Core_BAO_Domain::getDomain()->contact_id;
  }

  /**
   * Prepend "https://" to a URL that does not start with it. A URL given
   * with "http://" is moved to "https://" rather than getting a double
   * scheme.
   */
  protected static function withHttps(string $url): string {
    $url = trim($url);
    if ($url === '' || stripos($url, 'https://') === 0) {
      return $url;
    }
    if (stripos($url, 'http://') === 0) {
      return 'https://' . substr($url, 7);
    }
    return 'https://' . ltrim($url, '/');
  }

  protected function value(string $header): string {
    return $this->item[self::normalise($header)] ?? '';
  }

  /**
   * Header comparison key: lower case, single spaces, no trailing colon.
   */
  protected static function normalise(string $header): string {
    $header = preg_replace('/\s+/u', ' ', trim($header));
    return mb_strtolower(rtrim($header, ': '));
  }

}
