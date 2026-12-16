<?php
/**
 * src/Importer/ProjectImporter.php
 *
 * Imports Person contacts from a CSV file.
 *
 * CSV columns: source, eu-login, role, PIC, proposalNo
 *
 * Per row this importer will:
 *  1. Validate required fields
 *  2. Deduplicate by PIC (custom field) — skip or update depending on flag
 *  3. Create / update the Contact (Indivudual)
 *  4. Create / update the primary Address
 *  5. Create / update the Website
 *  6. Write custom fields (PIC, program) using dot-notation
 */

declare(strict_types=1);

class ContactImporter extends BaseImporter
{
    protected const ENTITY_TYPE     = 'Activity';
    protected const ENTITY_SUB_TYPE     = 'EIC_Awardee_Project';

    protected array $fieldMap;

    protected int $contact_id_a;
    protected int $contact_id_b;
    protected ?int $project_activity_id;
    protected ?int $relationship_id;
    protected ?int $activity_contact_id;
    protected string $relationship_type_id_name;

    public function __construct(array $config, ImportLogger $logger, ImportStats $stats)
    {
        parent::__construct($config, $logger, $stats);
        $this->PK = 'eu-login';
        $this->contact_id_a = -1;
        $this->fieldMap = FieldMap::contact();        
    }

    // -------------------------------------------------------------------------
    // Create
    // -------------------------------------------------------------------------

    protected function createEntity(array $buckets): int
    {
        if ($this->isDryRun()) {
            return 0;
        }
        if (!$this->relationship_id) {  
            
            $status = '';
            if ( array_key_exists('status', $buckets['custom']))
                $status = $buckets['custom']['status'];
            $entityValues = array_merge(
                ['relationship_type_id:name' => $this->relationship_type_id_name],
                ['contact_id_a' => $this->contact_id_a],
                ['contact_id_b' => $this->contact_id_b],
                ['is_active' => $status != 'REVOKED']
            );
            
            if ($this->project_activity_id)
                $entityValues = array_merge(
                    $entityValues,
                    [self::$CUSTOM_GROUP_HE_RELATIONSHIP.'.Horizon_Europe_Project' => $this->project_activity_id],
            );        

            $result = \Civi\Api4\Relationship::create(TRUE)
                ->setValues($entityValues)
                ->execute();
            $this->relationship_id = (int) $result->first()['id'];
        }

        if (!$this->activity_contact_id) {
            if ($this->project_activity_id) {
                $result = \Civi\Api4\ActivityContact::create(TRUE)
                    ->addValue('activity_id', $this->project_activity_id)
                    ->addValue('contact_id',  $this->contact_id_a)
                    ->addValue('record_type_id', 3) // Activity Targets
                    ->execute();
                $this->activity_contact_id = (int) $result->first()['id'];
            }
        }
        
        return $this->relationship_id;
    }

    // -------------------------------------------------------------------------
    // Update
    // -------------------------------------------------------------------------

    protected function updateEntity(array $entityIds, array $buckets): void
    {
        $this->createEntity($buckets);
    }

    /**
     * Look up the existing Relationship (and its ActivityContact, when the row
     * belongs to a project) for this eu-login / PIC / role combination.
     */
    protected function findByPK(string $pkName, array $row): MatchResult
    {
        // eu-login; role; PIC; proposalNo

        if ($this->isDryRun()) {
            return MatchResult::unprocessable();
        }

        $relationshipQuery = \Civi\Api4\Relationship::get()
            ->addSelect('id')
            ->addWhere('relationship_type_id:name', '=', $this->relationship_type_id_name)
            ->addWhere('contact_id_a', '=', $this->contact_id_a)
            ->addWhere('contact_id_b', '=', $this->contact_id_b)
            ->setLimit(1);

        // Match the HE project with NULL-safe semantics. For roles without a
        // project (e.g. LEAR) project_activity_id is null, and APIv4 "= null"
        // compiles to SQL "= NULL" which never matches — so the existing
        // relationship was never found and a duplicate create was attempted.
        if ($this->project_activity_id !== null) {
            $relationshipQuery->addWhere(self::$CUSTOM_GROUP_HE_RELATIONSHIP.'.Horizon_Europe_Project', '=', $this->project_activity_id);
        } else {
            $relationshipQuery->addWhere(self::$CUSTOM_GROUP_HE_RELATIONSHIP.'.Horizon_Europe_Project', 'IS NULL');
        }

        $result = $relationshipQuery->execute();

        $this->relationship_id = $result->count() > 0 ? (int) $result->first()['id'] : null;

        $result = \Civi\Api4\ActivityContact::get()
            ->addSelect('id')
            ->addWhere('record_type_id', '=', 3)
            ->addWhere('activity_id', '=', $this->project_activity_id)
            ->addWhere('contact_id', '=', $this->contact_id_a)
            ->setLimit(1)
            ->execute();        

        $this->activity_contact_id =  $result->count() > 0 ? (int) $result->first()['id'] : null;

        $ids = [
            'relationship_id'     => $this->relationship_id,
            'activity_contact_id' => $this->activity_contact_id,
        ];

        // Existence of the row is defined by the Relationship.
        if ($this->relationship_id === null) {
            return MatchResult::notFound($ids);
        }

        // The relationship exists. A project-bearing row also needs an
        // ActivityContact (Activity Target) record; if that is missing, the row
        // is only partially present and must be upserted (createEntity fills the
        // ActivityContact via its own guard). LEAR-style project-less rows have
        // no ActivityContact by design, so they count as fully found.
        if ($this->project_activity_id !== null && $this->activity_contact_id === null) {
            return MatchResult::partial($ids);
        }

        return MatchResult::found($ids);
    }
    
    /**
     * Explain a relationship failure by comparing what the relationship type
     * requires against the actual contacts involved. Turns a bare
     * "Invalid Relationship" into e.g.:
     *   rel=EIC_LEAR_For requires A=Individual/EIC_Registered, B=Organization/EIC_Awardee;
     *   got A=46#Individual/[] , B=42#Organization/[EIC_Awardee]
     */
    protected function describeDomainError(\Throwable $e): string
    {
        // Only relationship-related failures are worth annotating here.
        if (!isset($this->relationship_type_id_name)
            || $this->contact_id_a <= 0
            || !isset($this->contact_id_b)) {
            return '';
        }

        try {
            $type = \Civi\Api4\RelationshipType::get(FALSE)
                ->addSelect('contact_type_a', 'contact_sub_type_a', 'contact_type_b', 'contact_sub_type_b', 'is_active')
                ->addWhere('name_a_b', '=', $this->relationship_type_id_name)
                ->setLimit(1)
                ->execute()
                ->first();

            if (!$type) {
                return "relationship type '{$this->relationship_type_id_name}' not found";
            }

            $a = $this->describeContact($this->contact_id_a);
            $b = $this->describeContact($this->contact_id_b);

            $reqA = $this->formatTypeReq($type['contact_type_a'] ?? null, $type['contact_sub_type_a'] ?? null);
            $reqB = $this->formatTypeReq($type['contact_type_b'] ?? null, $type['contact_sub_type_b'] ?? null);

            $note = "rel={$this->relationship_type_id_name}"
                . (empty($type['is_active']) ? " (INACTIVE)" : "")
                . " requires A={$reqA}, B={$reqB}; got A={$a}, B={$b}";

            if ($this->project_activity_id !== null) {
                $note .= "; project_activity_id={$this->project_activity_id}";
            }
            return $note;
        } catch (\Throwable $inner) {
            // Diagnostics must never mask the original error.
            return '';
        }
    }

    /** Render "id#Type/[subtypes]" for a contact, or "id#(not found)". */
    private function describeContact(int $contactId): string
    {
        $c = \Civi\Api4\Contact::get(FALSE)
            ->addSelect('contact_type', 'contact_sub_type', 'is_deleted')
            ->addWhere('id', '=', $contactId)
            ->setLimit(1)
            ->execute()
            ->first();

        if (!$c) {
            return "{$contactId}#(not found)";
        }
        $subs = empty($c['contact_sub_type']) ? '[]' : '[' . implode(',', (array) $c['contact_sub_type']) . ']';
        $del  = !empty($c['is_deleted']) ? ' DELETED' : '';
        return "{$contactId}#{$c['contact_type']}/{$subs}{$del}";
    }

    /** Render the required "Type/subtype" side of a relationship type. */
    private function formatTypeReq($type, $subType): string
    {
        $sub = empty($subType) ? '(any)' : implode(',', (array) $subType);
        return ($type ?: '(any)') . '/' . $sub;
    }

    protected function getRelationshipTypeNameFromRole(string $role) : string
    {
        $relationship_type_id_name = 'EIC Project member of';
        switch ($role)
        {
            case 'COORDINATOR':
              $relationship_type_id_name = 'EIC_PCoco_For';
              break;
            case 'LEAR':
              $relationship_type_id_name = 'EIC_LEAR_For';
              break;
            case 'PARTICIPANT_CONTACT':
              $relationship_type_id_name = 'EIC_PaCo_For';
              break;
            case 'COORDINATOR_CONTACT':
              $relationship_type_id_name = 'EIC_Coco_For';
              break;              
        }
        return $relationship_type_id_name;
    }

    protected function validate(array $row, array $fieldMap): array
    {
        $fieldMapCheck = [];

        $fieldMapCheck = parent::validate($row, $fieldMap);
        if (!empty($fieldMapCheck))
            return $fieldMapCheck;


        // If the related role does not exist, we have an issue
        $this->relationship_type_id_name = $this->getRelationshipTypeNameFromRole($row['role']);
        if ($this->relationship_type_id_name == '')
        {
            $fieldMapCheck[] = "Role not found ".$row['role'];
            return $fieldMapCheck;
        }

        // If the related project does not exist, we have an issue
        if ($row['role'] == 'LEAR') // LEAR does not need a project
            $this->project_activity_id = null;
        else
        {
            if (!is_numeric($row['proposalNo']))
            {            
                $fieldMapCheck[] = "No project number ".$row['proposalNo'];
                return $fieldMapCheck;
            }
        
        // Get project activity
            $result = \Civi\Api4\Activity::get()
                ->addSelect('id')
                ->addWhere('activity_type_id:name', '=', static::ENTITY_SUB_TYPE)
                ->addWhere(self::$CUSTOM_GROUP_HE_PROJECT_INFO.'.Project_Number', '=',  $row['proposalNo'])
                ->addWhere('is_deleted', '=', false)
                ->setLimit(1)
                ->execute();
            
            // If the related project does not exist, we have an issue
            if ($result->count() == 0)
            {
                $fieldMapCheck[] = "Project not found ".$row['proposalNo'];
                return $fieldMapCheck;
            }
            $this->project_activity_id =  (int) $result->first()['id'];
        }
            

        // Get the individual
        if (array_key_exists('eu-login', $row) && $row['eu-login'] != '') {
            $result = \Civi\Api4\Contact::get()
                ->addSelect('id')
                ->addWhere('contact_type', '=', 'Individual')
                ->addWhere(self::$CUSTOM_GROUP_EIC_AWARDEE_REPRESENTATIVE.'.eulogin', '=', $row['eu-login'])
                ->addWhere('is_deleted', '=', false)
                ->setLimit(1)
                ->execute();
            if ($result->count() != 0)
                $this->contact_id_a =  (int) $result->first()['id'];
        }

        // Fall back to e-mail ONLY when eu-login did not resolve the individual.
        // Previously this ran unconditionally and overwrote a good eu-login match
        // with the e-mail match, which is frequently a *different* contact that
        // lacks the EIC_Registered sub-type — causing Relationship::create to
        // reject it as "Invalid Relationship".
        if ($this->contact_id_a == -1) {
            if (!array_key_exists('e-mail', $row) || $row['e-mail'] == '') {
                $fieldMapCheck[] = "Individual not found by eu-login and e-mail is empty ";
                return $fieldMapCheck;
            }

            $result = \Civi\Api4\Contact::get()
                ->addSelect('id')
                ->addWhere('contact_type', '=', 'Individual')
                ->addWhere('email_primary.email', '=', $row['e-mail'])
                ->addWhere('is_deleted', '=', false)
                ->setLimit(1)
                ->execute();
            // If the related individual does not exist, we have an issue
            if ($result->count() == 0)
            {
                $fieldMapCheck[] = "Individual not found ".$row['e-mail'];
                return $fieldMapCheck;
            }

            $this->contact_id_a =  (int) $result->first()['id'];
        }

        // $row['PIC']
        $result = \Civi\Api4\Contact::get()
            ->addSelect('id')
            ->addWhere('contact_type', '=', 'Organization')
            ->addWhere(self::$CUSTOM_GROUP_ORG_IDS.'.PIC', '=', $row['PIC'])
            ->addWhere('is_deleted', '=', false)
            ->setLimit(1)
            ->execute();
            
        // If the related organisation does not exist, we have an issue
        if ($result->count() == 0)
        {
            $fieldMapCheck[] = "Organization not found ".$row['PIC'];
            return $fieldMapCheck;
        }

        $this->contact_id_b =  (int) $result->first()['id'];

        return $fieldMapCheck;
    }
}