# GoogleSheetImport — Business Logic

One-time script that reads a Google Sheet export (JSON) and for each EIC Awardee row:

1. Updates 5 VentureMatch contact custom fields
2. Creates a note (if applicable)
3. Finds or creates the VentureMatch case, then updates it
4. Updates the calibration Meeting activity (if applicable)
5. Creates a first-reminder Task activity (if applicable)
6. Sets the IA as a case role via relationship
7. Creates checkin Task activities (Last_Checkin / Next_Checkin)
8. Creates Engagement cases for each listed investor

## Execution

```bash
cv php:eval 'CRM_NcConfig_GoogleSheetImport::create()->run();'
```

The script runs as user ID 1 (admin). All operations use **APIv4 only** (no SQL, no BAO).

## Input

**File:** `lib/civicrm-ext/nc_config/assets/GoogleSheet.json`

A JSON array of row objects. Each row represents one EIC Awardee:

```json
[
  {
    "PIC": 899460146,
    "Date": "2026-04-02T18:30:41.31",
    "Note": "Optional note text",
    "Status": "Done",
    "Calibration Session Sent": null,
    "Date First Reminder Sent": "2026-06-11T00:00:00",
    "Calibration_Date": "2026-04-22T00:00:00",
    "IA's": "ia@example.com",
    "Capacity": "Fast Track",
    "Pitch Deck": "5: Investor-grade",
    "C-Level / Team": "4: Strong",
    "Data Room": "4: Complete",
    "Financial Model": "Data Needed",
    "Last_Checkin": "2026-06-18T00:00:00",
    "Next_Checkin": "2026-07-23T00:00:00",
    "Investors": "the20fund.com,1991.vc,2100.vc"
  }
]
```

### Field Reference

| JSON Key | Purpose |
|----------|---------|
| `PIC` | **Required.** Organisation PIC number used to find the EIC_Awardee contact. |
| `Date` | Case start date. |
| `Status` | Case status (mapped, see below). |
| `Note` | If non-empty, creates a Note on the contact. |
| `Calibration_Date` | If set, updates the Meeting activity date + status (Completed/Scheduled). |
| `Calibration Session Sent` | If set (and no Calibration_Date), updates Meeting activity with status "Ongoing". |
| `Date First Reminder Sent` | If set, creates a "Date First Reminder Sent" Task activity. |
| `IA's` | IA email address — used to resolve the IA contact for relationships, reminders, checkins, and calibration meeting. |
| `Capacity` | Mapped to integer 1–4. |
| `Pitch Deck` | Mapped to integer 1–5. |
| `C-Level / Team` | Mapped to integer 1–5. |
| `Data Room` | Mapped to integer 1–5 (or -1 for "Data Needed"). |
| `Financial Model` | Mapped to integer 1–5 (or -1 for "Data Needed"). |
| `Last_Checkin` | If set, creates a Task activity (status: Completed). |
| `Next_Checkin` | If set, creates a Task activity (status: Scheduled). |
| `Investors` | Comma-separated investor **domain names** (e.g. `the20fund.com`). Each gets an Engagement case. |

---

## Step-by-Step Processing

### 1. Find Awardee Contact

```
Contact::get WHERE EIC_Organisation_identifiers.PIC = {pic} AND contact_sub_type IN ['EIC_Awardee']
```

If no contact found → row is **skipped**.

### 2. Update VentureMatch Custom Fields

Updates 5 fields on the contact (custom group `VentureMatch_Fields`):

| JSON Field | CiviCRM Field | Mapping |
|---|---|---|
| `Capacity` | `VentureMatch_Fields.Capacity` | "Low Touch"→1, "Medium Touch"→2, "High Touch"→3, "Fast Track"→4 |
| `Pitch Deck` | `VentureMatch_Fields.Pitch_Deck2` | "1: Draft"→1 … "5: Investor-grade"→5 |
| `C-Level / Team` | `VentureMatch_Fields.C_Level_Team2` | "1: Vague"→1 … "5: Exceptional"→5 |
| `Data Room` | `VentureMatch_Fields.Data_Room2` | "1: Scattered Docs"→1 … "5: Exemplary"→5, "Data Needed"→-1 |
| `Financial Model` | `VentureMatch_Fields.Financial_Model2` | "1: Basic"→1 … "5: Audit Ready"→5, "Data Needed"→-1 |

Unmapped values → NULL (mirrors FP "not_found: delete" behaviour).

### 3. Create Note (conditional)

If `Note` is non-empty:

```
Note::create {
  entity_id: {contact_id},
  entity_table: 'civicrm_contact',
  subject: 'Fundraising note',
  note: {value},
  privacy: 'None'
}
```

### 4. Find or Create VentureMatch Case

**Case type:** `eic_sr_venturematch`

**Lookup strategy** (first match wins):

1. **By PIC on case custom field:** `CiviCase::get WHERE case_type_id:name = 'eic_sr_venturematch' AND EIC_Awardee_information.Organisation_PIC_number = {pic}` (most recent by `start_date DESC`)
2. **By client contact:** `CaseContact::get WHERE contact_id = {contact_id}` → then `CiviCase::get WHERE id IN {case_ids} AND case_type_id:name = 'eic_sr_venturematch'` (most recent)
3. **Create new:** `CiviCase::create` with subject "Service Request - EIC VentureMatch (To be check)", `start_date` and `status_id:name` set at creation

**Update** (only for found cases, not newly created):
- `start_date` ← parsed `Date` field
- `status_id:name` ← mapped `Status` field

#### Status Mapping

| Google Sheet Value | CiviCRM Status Name |
|---|---|
| New /not Contacted | Requested |
| Calibration Scheduled | Calibration |
| Done | Done |
| Lost - Never heard back | Lost |
| Lost - WP1 | Lost |
| Lost - WP2 | Lost |
| Waiting for StartUp Reply | Waiting EU Survey answer |
| Waiting on Startup / Reprioritising | Reprioritising |
| WP1 - Support | Material refinement |
| WP2 - Investor Support | Investors Outreach |
| Event Supported | ??? (TBD) |

### 5. Calibration Meeting Activity (conditional)

Applies if `Calibration_Date` or `Calibration Session Sent` is non-empty.

Finds the **most recent Meeting activity** with subject CONTAINS "Calibration" on the case (ordered by `id DESC`).

If no matching activity exists, **creates** one:

```
Activity::create {
  activity_type_id: 'Meeting',
  subject: 'Calibration session',
  status_id: 'Scheduled',
  case_id: {case_id},
  source_contact_id: {EIC support (eic@support.eismea.eu)},
  target_contact_id: {awardee (client)},
  assignee_contact_id: {IA}  // only if IA found
}
```

> **If IA is not found:** the meeting is still created (no assignee). Output is suffixed with `(no IA)`.

Then applies the date + status update:

| Scenario | Condition | Date | Status |
|---|---|---|---|
| A | `Calibration_Date` is set | = parsed date | "Completed" if today or past, "Scheduled" if future |
| B | Only `Calibration Session Sent` is set | = parsed date | "Ongoing" |

Future/past comparison uses `DateTime` objects: `(new \DateTime($dateOnly)) > new \DateTime('today')`.

### 6. First Reminder Task (conditional)

Applies if `Date First Reminder Sent` is non-empty.

Creates:

```
Activity::create {
  activity_type_id: 'Task',
  subject: 'Date First Reminder Sent',
  status_id: 'Completed',
  activity_date_time: {parsed date},
  case_id: {case_id},
  source_contact_id: {EIC support (eic@support.eismea.eu)},
  target_contact_id: {awardee (client)},
  assignee_contact_id: {IA}  // only if IA found
}
```

> **If IA is not found:** the task is still created (no assignee). Output shows `(no IA)`.

### 7. IA Case Role (conditional)

Applies if `IA's` email is non-empty and a case exists.

Resolves the IA contact by email (`Email::get WHERE email = {value}`).

**Relationship type:** resolved by `name_a_b = 'EIC_Investment_Adviser_For'`.
- `contact_type_a` = Individual (IA)
- `contact_type_b` = Organization (Awardee)

| Scenario | Action |
|---|---|
| No existing relationship on case | **Create** with `contact_a = IA`, `contact_b = awardee (client)` |
| Existing relationship, IA already set on `contact_a` | **Skip** (already correct) |
| Existing relationship, different IA | **Update** `contact_id_a` to the new IA |

### 8. Checkin Tasks (conditional)

Applies if `Last_Checkin` and/or `Next_Checkin` are non-empty.

| JSON Field | Activity Status |
|---|---|
| `Last_Checkin` | Completed |
| `Next_Checkin` | Scheduled |

Each creates:

```
Activity::create {
  activity_type_id: 'Task',
  subject: 'Checkin',
  status_id: {Completed | Scheduled},
  activity_date_time: {parsed date},
  case_id: {case_id},
  source_contact_id: {EIC support (eic@support.eismea.eu)},
  target_contact_id: {awardee (client)},
  assignee_contact_id: {IA}  // only if IA found
}
```

> **If IA is not found:** the task is still created (no assignee). Output shows `(no IA)`.

### 9. Investor Engagement Cases (conditional)

Applies if `Investors` is non-empty.

For each comma-separated investor **domain**:

1. **Find** the investor: `Contact::get WHERE contact_sub_type IN ['Investor'] AND EIC_Organisation_identifiers.Company_Domain_Name = {domain}`
2. If not found → skipped (reported in output)
3. **Check for existing case:** `CiviCase::get WHERE case_type_id:name = 'eic_engagement'` joined on `CaseContact` for both the investor and the awardee
4. **If exists** → update the coordinator:
   - `CiviCase::update` → `creator_id = IA`
   - `Relationship::update` on existing "Case Coordinator is" (type 9) relationships → `contact_id_b = IA`
   - Output shows `(existing)`
5. **If not found** → create a new case:

```
CiviCase::create {
  case_type_id: 'eic_engagement',
  contact_id: [investor_id, awardee_id],  // 2 clients
  subject: "{Investor Display Name} - {Awardee Display Name}",
  creator_id: {IA}  // sets Case Coordinator role (same as UI behaviour)
}
```

6. **Fill client roles** on the new case using `CRM_NcAutomations_EngagementCaseAutocompleteHelper::getCaseClients()` which classifies clients by their `contact_sub_type`:
   - `Client_Roles.EIC_Awardee` ← the contact with `EIC_Awardee` subtype
   - `Client_Roles.Investor` ← the contact with `Investor` subtype

> **Case Coordinator:** On creation, `creator_id` is set to the IA — CiviCRM internally assigns the "Case Coordinator" role (identical to UI behaviour). On update of an existing case, both `creator_id` and the existing type-9 relationship records are updated to point to the IA.

---

## Key Design Decisions

| Decision | Rationale |
|---|---|
| APIv4 only | No SQL, no BAO — consistent, testable, works in CLI |
| Non-strict mode (`FALSE`) | Avoids CLI authorization failures |
| `CiviCase` entity (not `Case`) | APIv4 naming convention |
| Meeting activity ordered by `id DESC` | Safe against user date modifications |
| Calibration subject: "Calibration session" | Matches the actual activity subject used in the system |
| All activities: source = EIC support contact | Reporter is `eic@support.eismea.eu` (resolved once, cached) |
| All activities: target = awardee | The awardee is the "with contact" |
| All activities: assignee = IA (optional) | IA is the assignee only if found; activity is still created without one |
| Calibration meeting: no date at creation | Date is always set by the subsequent apply function |
| Future/past via `DateTime` objects | Type-safe comparison, no reliance on string format |
| Case update only for found cases | Newly created cases already have start_date + status set at creation |
| IA relationship: `contact_a = IA`, `contact_b = awardee` | `EIC_Investment_Adviser_For` has `contact_type_a = Individual` (IA), `contact_type_b = Organization` (Awardee) |
| Investor lookup by domain + subtype | More reliable than org name; investors identified by their web domain |
| Engagement case subject uses display_name | Human-readable, not the raw domain |
| Engagement case dedup by investor + awardee pair | Prevents duplicate cases on re-runs; existing cases get coordinator updated |
| Engagement case coordinator via `creator_id` | Same as UI behaviour — CiviCRM handles the role assignment internally on create |
| Existing engagement case: update type-9 relationships | `creator_id` on update doesn't trigger role logic; must update existing "Case Coordinator is" rels directly |
| Engagement case roles filled explicitly | The `civicrm_post` hook doesn't fire for APIv4 case creation in CLI |
| `findContactByEmail` helper | Reused in 4 places (calibration, reminder, IA role, checkins) |
| `getCaseClients()` made public | Avoids reflection; cleaner coupling to the automation helper |
| `SyncInvestor` action: non-strict mode | Rule engine runs with uid:0; strict-mode API calls fail authorization in CLI |

## Output Format

```
Loaded 2 row(s) from GoogleSheet.json

[OK] Row 0: PIC=899460146 → Contact #20542 (Mitra Bio)
    Fields:    Capacity=4, PitchDeck=5, CLevelTeam=4, DataRoom=4, FinancialModel=-1
    Case:      #1548 (created)
      Calibration: Meeting #12345 created → date=2026-04-22 00:00:00 - from Calibration Date, status=Completed
      Reminder: Task created (assignee=#45900, date=2026-06-11 00:00:00)
      IA: created (rel on case #1548)
      LastCheckin: created (2026-06-18 00:00:00); NextCheckin: created (2026-07-23 00:00:00)
    Investors: created [the20fund.com, 1991.vc, 2100.vc]

[OK] Row 1: PIC=876848864 → Contact #20543 (Involve Space)
    Fields:    Capacity=1, PitchDeck=4, CLevelTeam=3, DataRoom=4, FinancialModel=4
    Case:      #1549 (updated)
      Calibration: Meeting #12346 created → date=2026-04-10 00:00:00 - from Calibration Session Sent, status=Ongoing (no IA)
      Reminder: Task created (date=2026-06-10 00:00:00, no IA)
      IA: (email ia@example.com not found)
      LastCheckin: created (2026-06-24 00:00:00, no IA); NextCheckin: created (2026-07-29 00:00:00, no IA)
    Investors: created [2150.vc (existing), 216capital.vc, 2xn.vc]

Done — Updated: 2, Skipped: 0, Total: 2
```

> When the IA is not found, all activities are still created (no assignee). The output flags this with `(no IA)` so the operator can follow up.
