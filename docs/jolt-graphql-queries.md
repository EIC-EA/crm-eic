# JOLT GraphQL API — Verified Query Reference

All queries below were executed against the DEV endpoint (`2026-12-14`) and return valid results; the same queries work against PROD. Copy them into a GraphQL client or `curl` to test yourself.

- **Endpoint (PROD):** `https://rbzl02nmch.execute-api.us-west-2.amazonaws.com/production/graphql` (base `.../production`, `/graphql` suffix as in DEV)
- **Endpoint (DEV):** `https://2ncuwpu6y9.execute-api.us-west-2.amazonaws.com/dev/graphql`
- **Auth:** header `x-api-key: <API_KEY>` — the key **differs per environment**; set `JOLT_URL`/`JOLT_API_KEY` in `docker/.env` accordingly.

### curl usage

```bash
curl -sS -X POST "https://rbzl02nmch.execute-api.us-west-2.amazonaws.com/production/graphql" \
  -H "Content-Type: application/json" \
  -H "x-api-key: <API_KEY>" \
  -d '{"query":"{ organizationCount { companyCount investorCount total } }"}'
```

Or save the JSON payload (with `"query": "..."`) to a file and use `--data-binary @file.json`.

---

## 1. Counts (data sizes)

```graphql
{
  organizationCount {
    companyCount
    investorCount
    total
  }
}
```

> DEV at time of writing: **20,905 companies, 3,388 investors**.

---

## 2. Bulk pagination — companies (the core path)

`companySearch` pages through **all** companies. `filters: {}` means "everything". Pagination is `options: { page, pageSize }`; `pageSize` is **required**.

**Get the total count (must set `countOnly: true`):**

```graphql
query {
  companySearch(
    options: { countOnly: true, pageSize: 1 }
    filters: {}
  ) {
    count
  }
}
```

**Get one page of records** (count field is NOT returned unless `countOnly: true`):

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 2 }
    filters: {}
  ) {
    companies {
      uuid
      name
      domain
      domains
      eicPic
      description
      englishDescription
      summary
      foundedYear
      linkedinUrl
      organizationType
      clientFocus
      headquarterCountry
      headquarterCity
      headquarterRegion
      employeeCount
      employeeRange { min max }
      revenuesMin
      revenuesMax
      profitsMin
      profitsMax
      websites
    }
  }
}
```

> **Pagination loop:** page from 1; stop when cumulative records ≥ `count` (from a `countOnly` call) or when a page returns 0 items.

## 3. Bulk pagination — investors

```graphql
query {
  investorSearch(
    options: { page: 1, pageSize: 2 }
    filters: {}
  ) {
    investors {
      uuid
      name
      domain
      domains
      eicPic
      description
      englishDescription
      summary
      foundedYear
      linkedinUrl
      organizationType
      clientFocus
      headquarterCountry
      headquarterCity
      headquarterRegion
      employeeCount
      employeeRange { min max }
      revenuesMin
      revenuesMax
      profitsMin
      profitsMax
      websites
      # investor-specific:
      investmentStage
      dealSize
      industryExperience
      countryExperience
      totalFunding
      recentFunding
      investmentsCount
    }
  }
}
```

Count variant (same pattern as companies):

```graphql
query {
  investorSearch(options: { countOnly: true, pageSize: 1 }, filters: {}) {
    count
  }
}
```

> Note: `InvestorSearchInput` only exposes `fullTextFilter`, `semanticFilter`, `similarToFilter`, `employeeCountFilter`, `countryFilter`.

---

## 4. Filtered company search

All `filters` are optional — combine them freely. Verified working example:

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 3 }
    filters: {
      eicPicFilter: { eicPics: ["999999999"] }
      hasRaisedFilter: { hasRaised: true }
      countryFilter: { countries: ["FR"] }
    }
  ) {
    companies { uuid name domain eicPic headquarterCountry }
  }
}
```

Available filter names on `CompanySearchInput`:

| Filter | Input shape (fields) |
|---|---|
| `fullTextFilter` | `FullTextFilter` (text query) |
| `semanticFilter` | `SemanticFilter` |
| `similarToFilter` | `SimilarToFilter` |
| `employeeCountFilter` | `EmployeeCountFilter` |
| `countryFilter` | `CountryFilter` (`countries`) |
| `patentCountFilter` | `PatentCountFilter` |
| `industryFilter` | `IndustryFilter` |
| `jicsFilter` | `JicsFilter` |
| `eicTagFilter` | `EicTagFilter` (`eicTagUuids`) |
| `eicPicFilter` | `EicPicFilter` (`eicPics`) |
| `hasRaisedFilter` | `HasRaisedFilter` (`hasRaised`) |
| `hasRaisedSinceFilter` | `HasRaisedSinceFilter` |
| `hasRaisedAmountFilter` | `HasRaisedAmountFilter` |
| `hasExitedFilter` | `HasExitedFilter` |

Inspect any filter's exact fields with the introspection query (§14).

## 4a. Filtered investors search (all fields)

There is **no `uuid` filter** on `investorSearch` — `InvestorSearchInput` exposes only `fullTextFilter`, `semanticFilter`, `similarToFilter`, `employeeCountFilter`, `countryFilter`. Find an investor with a filter, then pick the record by uuid.

**By full-text keywords** — `fullTextFilter` uses `keywords`, and **requires `score`** in the selection:

```graphql
query {
  investorSearch(
    options: { page: 1, pageSize: 5 }
    filters: { fullTextFilter: { keywords: "Jolt Capital" } }
  ) {
    investors {
      score uuid kind name domain
      domains websites headquarterCountry headquarterCity headquarterRegion
      employeeCount employeeRange { min max }
      foundedYear description summary organizationType linkedinUrl
      revenuesMin revenuesMax profitsMin profitsMax
      totalFunding recentFunding investmentsCount dealSize
      eicPic clientFocus investmentStage industryExperience countryExperience
    }
  }
}
```

**By country** — `countryFilter` (no `score` needed):

```graphql
query {
  investorSearch(
    options: { page: 1, pageSize: 5 }
    filters: { countryFilter: { countries: ["FR"] } }
  ) {
    investors { uuid kind name domain headquarterCountry }
  }
}
```

Both verified against DEV: the `keywords: "Jolt Capital"` search returns `atom-org-jolt-capital.com` → "Jolt Capital" (FR, Paris) as the top hit; the FR country filter includes it.

Notes:
- Search results are typed `SearchedInvestorGraphQL` — scalar fields only. Nested monograph data (`funds[]`, `investmentRounds[]`, `team[]`, `industries[]`, …) is **not** available here; fetch it per uuid via `organization(organizationInput: { uuid })` (§6).
- For a single known uuid, `organization()` is the exact lookup: `organization(organizationInput: { uuid: "atom-org-jolt-capital.com" })` → `InvestorGraphQL`.

---

## 5. Company full monograph (nested fields)

The **bulk** search does NOT return the nested structures below. Fetch the full record per uuid via `organization()`.

```graphql
query {
  organization(
    organizationInput: {
      uuid: "atom-org-Preqin-352323"
      news: { page: 1 }
      fundingRounds: { page: 1 }
      team: { page: 1 }
      patents: { page: 1 }
    }
  ) {
    __typename
    ... on CompanyGraphQL {
      uuid kind name headquarterCountry domain domains eicPic
      description englishDescription summary foundedYear linkedinUrl
      organizationType clientFocus headquarterCity headquarterRegion
      employeeCount employeeRange { min max }
      revenuesMin revenuesMax profitsMin profitsMax
      websites
      aliases { name }
      industries { name uuid }
      specialities { name }
      categories { name uuid }
      technologies { name uuid }
      primaryIndustry { name }
      news { uuid title url source publicationDate }
      competitors { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      customers   { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      investors   { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      patents { uuid title }
      patentAggregations {
        patentCount
        activeOrPendingPatentCount
        globalJps { patentPower monopolyPower score }
      }
      team { uuid name title email linkedinUrl }
      fundingRounds { uuid name roundKind year month euroAmount usdAmount isVerified }
      roundAggregations {
        count
        cohort
        euroAmounts { total }
        usdAmounts { total }
      }
      investmentRounds { uuid name roundKind year month euroAmount usdAmount isVerified }
    }
  }
}
```

> `organization()` returns a **union** (`CompanyGraphQL | InvestorGraphQL`); always use inline fragments (`... on CompanyGraphQL` / `... on InvestorGraphQL`).
> Pagination inside the monograph is per-collection: `news:{page}`, `fundingRounds:{page}`, `team:{page}`, `patents:{page}`, `investmentRounds:{page}`, `investments:{page}`, etc.

---

## 6. Investor full monograph

InvestorGraphQL differs from CompanyGraphQL: **no** `primaryIndustry`, **no** `roundAggregations`; has `investorTypes`, `locationsAndMarkets`, `investmentIndustries`, and the scalar investor fields.

```graphql
query {
  organization(
    organizationInput: {
      uuid: "atom-org-jolt-capital.com"
      team: { page: 1 }
    }
  ) {
    __typename
    ... on InvestorGraphQL {
      uuid kind name headquarterCountry domain domains eicPic
      description englishDescription summary foundedYear linkedinUrl
      organizationType clientFocus headquarterCity headquarterRegion
      employeeCount employeeRange { min max }
      revenuesMin revenuesMax profitsMin profitsMax
      websites
      aliases { name }
      industries { name uuid }
      specialities { name }
      categories { name uuid }
      technologies { name uuid }
      competitors { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      customers   { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      team { uuid name title email linkedinUrl }
      investorTypes { name displayName }
      investmentStage
      dealSize
      industryExperience
      countryExperience
      totalFunding
      recentFunding
      investmentsCount
      locationsAndMarkets { name uuid }
      investmentIndustries { name uuid }
    }
  }
}
```

> `news`, `funds`, and `investmentRounds` are intentionally omitted.

---

## 6b. EIC_Awardee (awardee companies)

An EIC Awardee is the **`CompanyGraphQL`** variant returned by `organization()` (vs. `InvestorGraphQL` for investors). Its defining trait: **`eicPic` is always set** (9-digit EIC PIC) — use it as the awardee marker and as the dedup key (maps to `EIC_Organisation_identifiers.PIC` in SRM). All other queries are reused as-is: monograph field set §5, name lookup §7a, team members + founder-flag filter §11a.

**1. Find all EIC Awardees (bulk)** — paginate `companySearch` and keep rows where `eicPic != null`:

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 100 }
    filters: {}
  ) {
    companies {
      uuid
      name
      eicPic
      domain
    }
  }
}
```

> Verified in DEV: only ~1 in 200 companies carries an `eicPic` (the sample awardee has 23 team members).

**2. Look up by PIC (exact)** — `eicPicFilter` takes a list of 9-digit PICs and validates them:

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 5 }
    filters: { eicPicFilter: { eicPics: ["<9-digit EIC PIC>"] } }
  ) {
    companies {
      uuid
      name
      eicPic
    }
  }
}
```

**3. Awardee monograph** — `organization()` → `CompanyGraphQL` with `eicPic` + dedup keys + `team` (full §5 field set also available):

```graphql
query {
  organization(
    organizationInput: {
      uuid: "<awardee-uuid>"
      team: { page: 1 }
    }
  ) {
    __typename
    ... on CompanyGraphQL {
      uuid
      name
      eicPic
      domains
      domain
      team { uuid name title email linkedinUrl }
    }
  }
}
```

> Team members and the `isFounder`/`isPromisingFounder`/`isSerialFounder`/`isStrongFounder`/`isSuperFounder` filter work identically to investors — see §11a.

**4. Full awardee monograph** — the complete `CompanyGraphQL` field set (same as §5), verified against the real awardee `atom-org-nilt.com` (`eicPic` present, `kind: Company`, 23 team, 17 funding rounds, 85 patents):

```graphql
query {
  organization(
    organizationInput: {
      uuid: "atom-org-nilt.com"
      news: { page: 1 }
      fundingRounds: { page: 1 }
      team: { page: 1 }
      patents: { page: 1 }
    }
  ) {
    __typename
    ... on CompanyGraphQL {
      uuid kind name headquarterCountry domain domains eicPic
      description englishDescription summary foundedYear linkedinUrl
      organizationType clientFocus headquarterCity headquarterRegion
      employeeCount employeeRange { min max }
      revenuesMin revenuesMax profitsMin profitsMax
      websites
      aliases { name }
      industries { name uuid }
      specialities { name }
      categories { name uuid }
      technologies { name uuid }
      primaryIndustry { name }
      news { uuid title url source publicationDate }
      competitors { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      customers   { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      investors   { __typename ... on LightCompanyGraphQL { uuid name domain } ... on LightInvestorGraphQL { uuid name domain } }
      patents { uuid title }
      patentAggregations {
        patentCount
        activeOrPendingPatentCount
        globalJps { patentPower monopolyPower score }
      }
      team { uuid name title email linkedinUrl }
      fundingRounds { uuid name roundKind year month euroAmount usdAmount isVerified }
      roundAggregations {
        count
        cohort
        euroAmounts { total }
        usdAmounts { total }
      }
    }
  }
}
```

> `fundingRounds`/`roundAggregations` are the awardee's own funding history; `investmentRounds` exists on both types (see §6c) and is omitted here for consistency with §6.

**5. All EIC Awardees with all their fields (bulk)** — the bulk search returns the **scalar-only** `SearchedCompanyGraphQL` (no `team`/`fundingRounds`/`patents`/monograph — fetch those per awardee via §6b.4). Paginate `companySearch` (`options: { page, pageSize }`) and keep the rows where `eicPic != null`. Verified in DEV: ~1 awardee per 100 companies, 24 of 36 fields populated on the sample awardee:

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 100 }
    filters: {}
  ) {
    companies {
      uuid
      kind
      name
      eicPic
      domain
      domains
      description
      englishDescription
      summary
      foundedYear
      linkedinUrl
      organizationType
      clientFocus
      headquarterCountry
      headquarterCity
      headquarterRegion
      employeeCount
      employeeRange { min max }
      revenuesMin
      revenuesMax
      profitsMin
      profitsMax
      websites
      logoUrl
      twitterUrl
      facebookUrl
      googleUrl
      crunchbaseUrl
      angellistUrl
      followers
      publicCompany
      doesInvestSometime
      employeeChart { date value }
      revenues { year amount { min max } currency source name }
      profits { year amount { min max } currency source name }
      counts { fieldName fieldValue }
    }
  }
}
```

> Iterate pages (increment `page` until a page returns fewer than `pageSize` rows) and filter `eicPic != null` to collect the full awardee list. `score` is only selectable when a `fullTextFilter` is used (§7a note).
>
> **No server-side "eicPic is not null" filter exists.** `eicPicFilter` accepts only a list of exact 9-digit PICs (an empty list returns everything, and non-9-digit values error out). Enumerating awardees therefore always requires the client-side `eicPic != null` check above.

**6. Filter by EIC tag** — `eicTagFilter` narrows the bulk search to companies carrying an EIC thematic tag (tag uuids come from `getTaxonomies`, not from the PIC system):

```graphql
query {
  getTaxonomies(getTaxonomiesInput: { eicTag: true }) {
    eicTags { name uuid }
  }
}
```

```graphql
query {
  companySearch(
    options: { page: 1, pageSize: 100 }
    filters: { eicTagFilter: { eicTagUuids: ["tag-eic-D-I"] } }
  ) {
    companies {
      uuid
      name
      eicPic
      domain
    }
  }
}
```

> Verified: `tag-eic-D-I` (AI, Data & ICT) — DEV 8 companies, **PROD 83** — all with `eicPic` (i.e. EIC Awardees). So EIC tags can act as a server-side narrowing filter for awardees; combine with the `eicPic != null` check to stay exact. 150+ tags exist (e.g. `tag-eic-G-E` Energy, `tag-eic-H-B` Health Biotech, `tag-eic-D-S` Space).

**7. Count awardees** — there is **no** server-side "awardee count" and no "eicPic is not null" filter, so an exact count is computed client-side from §6b.5 (count the rows where `eicPic != null`). Two server-side counts are available as context / proxies:

**a. Total companies / investors (overall dataset):**

```graphql
query {
  organizationCount {
    companyCount
    investorCount
    total
  }
}
```

> **PROD** (`2026-12-16`): 5,515,680 companies, 112,027 investors, 5,627,215 total. DEV: 20,909 / 3,389 / 24,297.

**b. Per EIC tag (countOnly + `eicTagFilter`):**

```graphql
query {
  companySearch(
    options: { countOnly: true, pageSize: 1 }
    filters: { eicTagFilter: { eicTagUuids: ["tag-eic-D-I"] } }
  ) {
    count
  }
}
```

> **PROD:** `tag-eic-D-I` → 83 (DEV: 8). Note companies can carry several tags, so summing across tags double-counts — use it for a single tag or as an upper bound, and rely on the §6b.5 `eicPic != null` count for the exact awardee number.

**c. Exact awardee count** — the only way to count **only awardees**: paginate all companies (as in §6b.5) and count the rows where `eicPic != null`.

> **The total-count queries above do NOT isolate awardees.** `organizationCount` exposes only `companyCount`/`investorCount`/`total` — i.e. **all** companies, not awardees. There is no server-side "eicPic is not null" filter or count: `eicPicFilter` requires exact 9-digit PICs, `eicTagFilter` is tag-based and tags overlap. Hence the exact count below must inspect `eicPic` per record.
> - **DEV** (full scan, `2026-12-15`): **144 awardees** / 20,909 companies.
> - **PROD** (5,515,680 companies ≈ 1,104 pages at 5,000/page — full scan impractical / rate-limited): **sampled estimate ≈ 1,000 awardees** (~0.02% density; 9 awardees in 50,000 sampled rows across the dataset).

```graphql
query {
  companySearch(options: { countOnly: true, pageSize: 1 }, filters: {}) {
    count
  }
}
```

```php
$awardees = 0;
$page = 1;
$pageSize = 500;
do {
  $payload = $this->fetchGraphQL($pageQuery, ['page' => $page, 'pageSize' => $pageSize]);
  $companies = $payload['data']['companySearch']['companies'];
  $awardees += count(array_filter($companies, static fn($co) => !empty($co['eicPic'])));
  $page++;
} while (count($companies) === $pageSize);
```

---

## 6c. CompanyGraphQL vs InvestorGraphQL — field diff

Introspected from the schema: **CompanyGraphQL = 73 fields, InvestorGraphQL = 84 fields, 70 common** — identical on DEV (`2026-12-15`) and PROD (`2026-12-16`).

**Only on the awardee (`CompanyGraphQL`) — 3 fields:**
- `primaryIndustry`
- `roundAggregations`
- `doesInvestSometime`

**Only on the investor (`InvestorGraphQL`) — 14 fields:**
- `investmentStage`, `dealSize`
- `industryExperience`, `countryExperience`
- `totalFunding`, `recentFunding`, `investmentsCount`
- `funds`, `fundStages`
- `investments`
- `locationsAndMarkets`, `investmentIndustries`
- `commitments`, `contributors`

The 70 shared fields cover identity/basics (`uuid`, `name`, `eicPic`, `domain(s)`, `websites`, …), geography, workforce, financials, classification, and the nested lists `news`, `team`, `competitors`, `customers`, `investors`, `patents`/`patentAggregations`, `fundingRounds`, and `investmentRounds`.

> Note: `investmentRounds` exists on **both** types — it is NOT company-only (earlier versions of this doc implied otherwise).

### Full field reference (87 fields)

Introspected from the DEV schema (`2026-12-15`). "Investor" = `InvestorGraphQL`, "Awardee" = `CompanyGraphQL`; `✓` = present, `—` = absent. **Searchable (bulk)** = returned by `companySearch`/`investorSearch` (`SearchedCompanyGraphQL`/`SearchedInvestorGraphQL`) — "Both"/"Awardee"/"Investor" or `—` if monograph-only. `!` after a type means non-null; `[...]` list elements are non-null.

| Field | Type | Investor | Awardee | Searchable (bulk) |
|---|---|---|---|---|
| `uuid` | String! | ✓ | ✓ | Both |
| `kind` | String! | ✓ | ✓ | Both |
| `name` | String! | ✓ | ✓ | Both |
| `domain` | String | ✓ | ✓ | Both |
| `domains` | String! | ✓ | ✓ | Both |
| `eicPic` | String | ✓ | ✓ | Both |
| `description` | String | ✓ | ✓ | Both |
| `englishDescription` | String | ✓ | ✓ | Both |
| `summary` | String | ✓ | ✓ | Both |
| `foundedYear` | Float | ✓ | ✓ | Both |
| `linkedinUrl` | String | ✓ | ✓ | Both |
| `logoUrl` | String | ✓ | ✓ | Both |
| `organizationType` | OrganizationTypeEnum | ✓ | ✓ | Both |
| `clientFocus` | String! | ✓ | ✓ | Both |
| `publicCompany` | Boolean | ✓ | ✓ | Both |
| `marketCode` | String | ✓ | ✓ | Both |
| `websites` | String! | ✓ | ✓ | Both |
| `followers` | Float | ✓ | ✓ | Both |
| `aliases` | [AliasGraphQL!] | ✓ | ✓ | — |
| `headquarterCountry` | String | ✓ | ✓ | Both |
| `headquarterCity` | String | ✓ | ✓ | Both |
| `headquarterRegion` | String | ✓ | ✓ | Both |
| `headquarterSubregion` | String | ✓ | ✓ | Both |
| `headquarterCityLatitude` | String | ✓ | ✓ | Both |
| `headquarterCityLongitude` | String | ✓ | ✓ | Both |
| `headquarterRegionLatitude` | String | ✓ | ✓ | Both |
| `headquarterRegionLongitude` | String | ✓ | ✓ | Both |
| `isHeadquarterGeoOK` | Boolean | ✓ | ✓ | Both |
| `employeeCount` | Float | ✓ | ✓ | Both |
| `employeeRange` | RangeGraphQL | ✓ | ✓ | Both |
| `employeeChart` | [DealroomChartPointGraphQL!] | ✓ | ✓ | Both |
| `jobOpenings` | Float | ✓ | ✓ | — |
| `revenuesMin` | Float | ✓ | ✓ | Both |
| `revenuesMax` | Float | ✓ | ✓ | Both |
| `profitsMin` | Float | ✓ | ✓ | Both |
| `profitsMax` | Float | ✓ | ✓ | Both |
| `revenues` | [FinancialDataPointGraphQL!] | ✓ | ✓ | Both |
| `profits` | [FinancialDataPointGraphQL!] | ✓ | ✓ | Both |
| `industries` | [TaxonomyGraphQL!] | ✓ | ✓ | — |
| `primaryIndustry` | TaxonomyGraphQL | — | ✓ | — |
| `specialities` | [OntologyGraphQL!] | ✓ | ✓ | — |
| `categories` | [TaxonomyGraphQL!] | ✓ | ✓ | — |
| `technologies` | [TaxonomyGraphQL!] | ✓ | ✓ | — |
| `fundingRounds` | [LightRoundGraphQL!] | ✓ | ✓ | — |
| `roundAggregations` | RoundAggregationsGraphQL | — | ✓ | — |
| `investmentRounds` | [LightRoundGraphQL!] | ✓ | ✓ | — |
| `investors` | [LightOrganizationGraphQL!] | ✓ | ✓ | — |
| `customers` | [LightOrganizationGraphQL!] | ✓ | ✓ | — |
| `competitors` | [LightOrganizationGraphQL!] | ✓ | ✓ | — |
| `providers` | [LightOrganizationGraphQL!] | ✓ | ✓ | — |
| `subsidiaries` | [LightOrganizationGraphQL!] | ✓ | ✓ | — |
| `team` | [LightPersonGraphQL!] | ✓ | ✓ | — |
| `news` | [LightNewsGraphQL!] | ✓ | ✓ | — |
| `events` | [EventGraphQL!] | ✓ | ✓ | — |
| `patents` | [LightPatentGraphQL!] | ✓ | ✓ | — |
| `patentAggregations` | PatentAggregationsGraphQL | ✓ | ✓ | — |
| `experiences` | [ExperienceGraphQL!] | ✓ | ✓ | — |
| `counts` | [RecordGraphQL!] | ✓ | ✓ | Both |
| `additionalDealroomData` | AdditionalDealroomCompanyDataGraphQL! | ✓ | ✓ | — |
| `dealroomSignal` | DealroomSignalGraphQL | ✓ | ✓ | — |
| `coresignalDocument` | JSONObject | ✓ | ✓ | — |
| `twitterUrl` | String | ✓ | ✓ | Both |
| `facebookUrl` | String | ✓ | ✓ | Both |
| `googleUrl` | String | ✓ | ✓ | Both |
| `crunchbaseUrl` | String | ✓ | ✓ | Both |
| `angellistUrl` | String | ✓ | ✓ | Both |
| `appDownloadsAndroidChart` | [DealroomChartPointGraphQL!] | ✓ | ✓ | — |
| `websiteTrafficEstimatesChart` | [DealroomChartPointGraphQL!] | ✓ | ✓ | — |
| `hasPromisingFounder` | Boolean | ✓ | ✓ | — |
| `hasStrongFounder` | Boolean | ✓ | ✓ | — |
| `hasSuperFounder` | Boolean | ✓ | ✓ | — |
| `doesInvestSometime` | Boolean | — | ✓ | Awardee |
| `investmentStage` | String! | ✓ | — | Investor |
| `dealSize` | String | ✓ | — | Investor |
| `industryExperience` | String! | ✓ | — | Investor |
| `countryExperience` | String! | ✓ | — | Investor |
| `totalFunding` | Float | ✓ | — | Investor |
| `recentFunding` | Float | ✓ | — | Investor |
| `investmentsCount` | Float | ✓ | — | Investor |
| `investorTypes` | [InvestorTypeGraphQL!] | ✓ | ✓ | — |
| `funds` | [LightFundGraphQL!] | ✓ | — | — |
| `fundStages` | [TaxonomyGraphQL!] | ✓ | — | — |
| `investments` | [LightCompanyGraphQL!] | ✓ | — | — |
| `locationsAndMarkets` | [TaxonomyGraphQL!] | ✓ | — | — |
| `investmentIndustries` | [TaxonomyGraphQL!] | ✓ | — | — |
| `commitments` | [LightCommitmentGraphQL!] | ✓ | — | — |
| `contributors` | [LightCommitmentGraphQL!] | ✓ | — | — |

> Nested object fields require a sub-selection (e.g. `employeeRange { min max }`); see the field-reference types above.

**Highlights:**

- **Shared identity / dedup keys** (on both): `uuid`, `name`, `domain`, `domains`, `eicPic`, `websites`.
- **Awardee-only (3):** `primaryIndustry`, `roundAggregations`, `doesInvestSometime`.
- **Investor-only (14):** `investmentStage`, `dealSize`, `industryExperience`, `countryExperience`, `totalFunding`, `recentFunding`, `investmentsCount`, `funds`, `fundStages`, `investments`, `locationsAndMarkets`, `investmentIndustries`, `commitments`, `contributors`.
- **Team members** (`team`, `[LightPersonGraphQL!]`) and the founder flags (`hasPromisingFounder`/`hasStrongFounder`/`hasSuperFounder` on the org, plus the per-person flags in §11a) exist on **both**.
- **`investmentRounds`** is on both — investors participate in rounds, awardees raise them.
- **Searchable (bulk) in both** (44/50 search fields): scalars like `uuid`, `name`, `eicPic`, `description`, `headquarterCountry`, `employeeRange`, `revenues`/`profits`, social URLs, `counts`. **Monograph-only** (nested/classification): `team`, `news`, `fundingRounds`, `investmentRounds`, `patents`, `industries`/`specialities`/`categories`/`technologies`, `aliases`, founder flags, and all investor lists.
- **`score`** exists only on the search-result types (not the monograph) and is selectable only when a `fullTextFilter` is used (§7a).

---

## 7. Lookup by domain

```graphql
query {
  findOrganizationByDomain(domain: "jolt-capital.com") {
    __typename
    ... on LightCompanyGraphQL { uuid name domain }
    ... on LightInvestorGraphQL { uuid name domain investmentStage }
  }
}
```

## 7a. Lookup by name (fuzzy)

`organizationFuzzySearch` matches an organisation by name. Returns a list of `VeryLightOrganizationGraphQL` (`uuid`, `kind`, `name`, `domain`, `domains`, `headquarterCountry`). Verified with `input: "Jolt Capital"` → exactly `atom-org-jolt-capital.com` / `Jolt Capital` / `jolt-capital.com`.

```graphql
query {
  organizationFuzzySearch(
    fuzzySearchInput: { input: "Jolt Capital", maxResult: 10 }
  ) {
    uuid
    kind
    name
    domain
    domains
    headquarterCountry
  }
}
```

> Use the returned `uuid` as input to `organization()` (§5/§6) to fetch the full monograph (incl. `team`), or to `lightOrganizations` (§8).
> `companySearch(filters: { fullTextFilter: { keywords: ... } })` is **relevance-based**, not an exact-name lookup — tested with `"Jolt Capital"` it returned unrelated companies (Eyeota, FOGALE Sensors, …), so it is NOT suitable for resolving a known company name.

## 8. Light organizations by uuid list

```graphql
query {
  lightOrganizations(uuids: ["atom-org-jolt-capital.com", "atom-org-Preqin-352323"]) {
    ... on LightCompanyGraphQL { uuid kind name domain }
    ... on LightInvestorGraphQL { uuid kind name domain }
  }
}
```

---

## 9. Funds

**Light funds** (from the investor monograph above): `uuid, name, fundKind, amount, currency, euroAmount, usdAmount, counts` — no status/year.

**Full fund monographs (`getFunds`):**

```graphql
query {
  getFunds(getFundsInput: { uuids: ["atom-fund-Dealroom-18178"] }) {
    uuid
    name
    fundKind
    status
    isClosed
    year
    amount
    currency
    euroAmount
    usdAmount
    owner { name uuid }
    investmentIndustries { name uuid }
    locationsAndMarkets { name uuid }
    rounds { uuid name roundKind year month euroAmount usdAmount isVerified }
    portfolio { name uuid }
  }
}
```

Single fund:

```graphql
query {
  fund(uuid: "atom-fund-Dealroom-18178") {
    uuid name fundKind status isClosed year amount currency euroAmount usdAmount
    owner { name headquarterCountry domain }
  }
}
```

---

## 10. Rounds (incl. participating investors)

`LightRoundGraphQL` (used inside `fundingRounds`/`investmentRounds`) does **not** expose investors. Use `getRounds` for investor details per round:

```graphql
query {
  getRounds(getRoundInput: { uuids: ["atom-round-CapitalIQ-1804930673"] }) {
    uuid
    roundKind
    euroAmount
    usdAmount
    month
    year
    investors { uuid name }
    company { name uuid }
  }
}
```

---

## 11. Persons / team experiences

`LightPersonGraphQL` (used inside `team`) has `uuid, name, title, email, linkedinUrl, isFounder, ...` — **no** experiences. Use `personV2` per person:

```graphql
query {
  personV2(personInput: { uuid: "atom-person-Apollo-6109033ff697e50001da2b24" }) {
    uuid
    name
    title
    email
    linkedinUrl
    experiences {
      title
      description
    }
  }
}
```

---

## 11a. Team members — all available fields (`LightPersonGraphQL`)

`team` inside the monograph is a list of `LightPersonGraphQL` (paged via `team: { page: 1 }`). Full field set, introspected from the DEV schema (`2026-12-15`). Team is always scoped to **one organisation** — the API has no global "all team members" query root (person access is only `personV2` by uuid and `findPersonByLinkedinId`). To get the whole dataset you must iterate all organisations and union their teams (see below).

The org is passed as the **variable** `$uuid` (from §7a name lookup, or §5/§6 if you already know it). Send it in the request `variables`, not in the query text:

```json
{
  "query": "query TeamMembers($uuid: String!) { ... }",
  "variables": { "uuid": "atom-org-jolt-capital.com" }
}
```

In GraphiQL/Postman put it in the **Query Variables** pane. Get the org's uuid by name via §7a (`organizationFuzzySearch`).

```graphql
query TeamMembers($uuid: String!) {
  organization(
    organizationInput: {
      uuid: $uuid
      team: { page: 1 }
    }
  ) {
    __typename
    ... on InvestorGraphQL {
      team {
        uuid
        name
        title
        email
        linkedinUrl
        description
        backgrounds
        isFounder
        isPromisingFounder
        isSerialFounder
        isStrongFounder
        isSuperFounder
        websiteUrl
        twitterUrl
        facebookUrl
        googleUrl
        crunchbaseUrl
        angellistUrl
        dealroomUrl
      }
    }
    ... on CompanyGraphQL {
      team {
        uuid
        name
        title
        email
        linkedinUrl
        description
        backgrounds
        isFounder
        isPromisingFounder
        isSerialFounder
        isStrongFounder
        isSuperFounder
        websiteUrl
        twitterUrl
        facebookUrl
        googleUrl
        crunchbaseUrl
        angellistUrl
        dealroomUrl
      }
    }
  }
}
```

> Field list (20 fields): `uuid`, `name`, `title`, `email`, `linkedinUrl`, `description`, `backgrounds`, `isFounder`, `isPromisingFounder`, `isSerialFounder`, `isStrongFounder`, `isSuperFounder`, `websiteUrl`, `twitterUrl`, `facebookUrl`, `googleUrl`, `crunchbaseUrl`, `angellistUrl`, `dealroomUrl`.
> `backgrounds` is a `[String!]` list; everything else is a scalar. `uuid` is non-null, the rest may be `null`.
> Team members have **no** `experiences` — fetch a full person profile per uuid via `personV2` (§11).

### All team members (entire dataset)

No single query returns every team member. Compose the existing patterns:

1. **Bulk-paginate all organisations** — `companySearch` + `investorSearch` with `filters: {}` (§2 / §3), collect their `uuid`s. Search results are scalar-only — `team` is **not** included there.
2. **Fetch `team` per organisation** — run the `TeamMembers` query above once per org uuid.
3. **Union + dedupe** by person `uuid` (a person can appear on several orgs' teams).

PHP sketch (same Guzzle stack as the importer):

```php
$allMembers = [];
$seen = [];

foreach ($orgUuids as $orgUuid) {
  // §11a TeamMembers query, uuid passed as a variable.
  $payload = $this->fetchGraphQL($teamQuery, ['uuid' => $orgUuid]);
  $team = $payload['data']['organization']['team'] ?? [];
  foreach ($team as $member) {
    $key = $member['uuid'];
    if (!isset($seen[$key])) {
      $seen[$key] = TRUE;
      $allMembers[] = $member;
    }
  }
}
```

> Cost: one monograph request per organisation (pagination applies inside each `team`, but most teams fit on `page: 1`).

### Filtering team members by founder flags

The JOLT API cannot filter `team` server-side — the monograph input `team` only accepts `{ page }` (`PageNumberGraphQL` has a single `page: Float` field; confirmed via introspection `2026-12-15`), and GraphQL has no per-item WHERE clause. Fetch the full list (§11a query) and **filter client-side**: keep a member only when at least one of `isFounder`, `isPromisingFounder`, `isSerialFounder`, `isStrongFounder`, `isSuperFounder` is `true` (`null`/`false` → drop).

```php
// Keep team members where at least one founder flag is true.
private const FOUNDER_FLAGS = ['isFounder', 'isPromisingFounder', 'isSerialFounder', 'isStrongFounder', 'isSuperFounder'];

$founders = array_values(array_filter(
  $team,
  static fn(array $member): bool => (bool) array_filter(
    array_intersect_key($member, array_flip(self::FOUNDER_FLAGS)),
  ),
));
```

> Verified against `atom-org-jolt-capital.com` (40 team members): the filter keeps only the members where a flag is truthy — exactly 1 here (Philippe Laval — `isFounder`, `isSerialFounder`, `isStrongFounder` all `true`).

---

## 12. Patents

```graphql
query {
  getPatents(getPatentInput: { uuids: ["GooglePatents-Patent-95695865"] }) {
    uuid
    title
    abstract
    url
    status
    publicationNumbers
    priorityDate
    familyId
    citedBy
    cpcCodes
  }
}
```

---

## 13. Taxonomies (controlled vocabularies)

```graphql
query {
  getTaxonomies(getTaxonomiesInput: { technology: true, category: true, industry: true }) {
    industries { name uuid }
    categories { name uuid }
    technologies { name uuid }
  }
}
```

---

## 14. Introspection (schema discovery)

GraphQL exposes its whole schema through introspection — you just query the meta-types. Save the **full** query below to a file and POST it to dump the entire schema (all types, fields, inputs, enums, directives) as JSON:

```bash
cat > /tmp/opencode/introspection.json <<'EOF'
{"query":"query IntrospectionQuery { __schema { queryType { name } mutationType { name } subscriptionType { name } types { ...FullType } directives { name description locations args { ...InputValue } } } } fragment FullType on __Type { kind name description fields(includeDeprecated: true) { name description args { ...InputValue } type { ...TypeRef } isDeprecated deprecationReason } inputFields { ...InputValue } interfaces { ...TypeRef } enumValues(includeDeprecated: true) { name description isDeprecated deprecationReason } possibleTypes { ...TypeRef } } fragment InputValue on __InputValue { name description type { ...TypeRef } defaultValue } fragment TypeRef on __Type { kind name ofType { kind name ofType { kind name ofType { kind name ofType { kind name ofType { kind name ofType { kind name ofType { kind name } } } } } } } }"}
EOF

curl -sS -X POST "https://rbzl02nmch.execute-api.us-west-2.amazonaws.com/production/graphql" \
  -H "Content-Type: application/json" \
  -H "x-api-key: <API_KEY>" \
  --data-binary @/tmp/opencode/introspection.json -o /tmp/opencode/jolt-schema.json
```

> For DEV, swap the URL for `https://2ncuwpu6y9.execute-api.us-west-2.amazonaws.com/dev/graphql`.

Readable SDL instead of JSON (uses the same introspection query under the hood):

```bash
npx get-graphql-schema -H "x-api-key: <API_KEY>" \
  https://rbzl02nmch.execute-api.us-west-2.amazonaws.com/production/graphql > schema.graphql
```

Lighter, targeted introspection — query roots / types in one request (max **5** type subqueries per request):

```graphql
{
  __schema {
    queryType { name }
    mutationType { name }
    types { name kind }
  }
}
```

Fields of any type:

```graphql
{
  __type(name: "CompanyGraphQL") { fields { name type { kind name ofType { kind name ofType { kind name } } } } }
  __type(name: "CompanySearchInput") { inputFields { name type { kind name ofType { kind name ofType { kind name } } } } }
}
```

> `OBJECT`/`INTERFACE` types use `fields`; `INPUT_OBJECT` types use `inputFields`. Max **5** type subqueries per request.

---

## 15. Field availability — XLSX mapping source

Which JOLT variable (from `JOLT_Data_Mapping.xlsx`, "Yes" rows) is available where:

| XLSX variable (Yes) | Bulk search | organization() monograph | Extra hop needed |
|---|---|---|---|
| `uuid`, `name`, `domain/domains`, `websites` | ✅ | ✅ | — |
| `description`, `englishDescription`, `summary` | ✅ | ✅ | — |
| `foundedYear`, `linkedinUrl`, `organizationType`, `clientFocus` | ✅ | ✅ | — |
| `headquarterCountry/City/Region` | ✅ | ✅ | — |
| `employeeCount`, `employeeRange` | ✅ | ✅ | — |
| `revenuesMin/Max`, `profitsMin/Max` | ✅ | ✅ | — |
| `eicPic` (not in XLSX, useful for dedup) | ✅ | ✅ | — |
| `investmentStage`, `dealSize`, `industryExperience`, `countryExperience`, `totalFunding`, `recentFunding`, `investmentsCount` (investor) | ✅ | ✅ | — |
| `aliases` | ❌ | ✅ | — |
| `industries[]`, `specialities[]`, `categories[]`, `technologies[]`, `primaryIndustry` | ❌ | ✅ | — |
| `fundingRounds[]name/roundKind/year/euroAmount` | ❌ | ✅ (LightRound) | — |
| `fundingRounds[]investors[]` | ❌ | ❌ | `getRounds` per round |
| `fundingRounds[]funds[]` | ❌ | ❌ | not exposed directly |
| `roundAggregations` count/cohort/totals | ❌ | ✅ (company only) | — |
| `patentAggregations` count/active/globalJps | ❌ | ✅ | — |
| `investors[]`, `customers[]`, `competitors[]` | ❌ | ✅ (light orgs) | — |
| `team[]` uuid/name/title/email/linkedin | ❌ | ✅ (LightPerson) | — |
| `team[].experiences[]` | ❌ | ❌ | `personV2` per person |
| `news[]` title/url/source/date | ❌ | ✅ (LightNews) | — |
| `investmentRounds[]`, `investorTypes[]` (investor) | ❌ | ✅ | — |
| `funds[]` uuid/name/fundKind/amount | ❌ | ✅ (LightFund) | — |
| `funds[]` status/isClosed/year | ❌ | ❌ | `getFunds` / `fund` |
| `searchCompanies/searchInvestors`, `findSimilarCompaniesByUuid`, `getShortestCoInvestmentPaths` | n/a | n/a | **functions, not data** — excluded (XLSX row 110 note) |

---

## Notes & gotchas

1. `count` field **requires** `options: { countOnly: true }` — otherwise the query errors out (even if you don't select `count`… no: selecting `count` without `countOnly: true` errors).
2. `options.pageSize` is **required** (NON_NULL) on both search queries.
3. `organizationType` is an enum (`OrganizationTypeEnum`): `EDUCATIONAL_INSTITUTION, GOVERNMENT_AGENCY, NONPROFIT, PARTNERSHIP, PRIVATELY_HELD, PUBLIC_COMPANY, SELF_EMPLOYED, SELF_OWNED, SOLE_PROPRIETORSHIP, ...`.
4. `employeeRange` is `{ min, max }` (both Float, NON_NULL); `revenues`/`profits` are time-series lists.
5. `LightOrganizationGraphQL` is a union — use `... on LightCompanyGraphQL` / `... on LightInvestorGraphQL` fragments.
6. DEV returned `eicPic: null` on the sampled records; confirm PIC coverage on DEV/PROD before relying on it for matching.
7. Monograph nested lists are paginated via `PageNumberGraphQL` (`{ page: Float }`) — iterate pages for large collections (news, fundingRounds, team).
8. The API key is a secret: keep it in `docker/.env` (`JOLT_API_KEY`), never in code or committed docs.
