<?php
use CRM_NcConfig_ExtensionUtil as E;

return [
  [
    'name' => 'CustomGroup_JOLT_company_geography',
    'entity' => 'CustomGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'JOLT_company_geography',
        'title' => E::ts('Company — geography'),
        'extends' => 'Organization',
        'extends_entity_column_value' => ['EIC_Awardee', 'Investor'],
        'weight' => 35,
        'collapse_adv_display' => TRUE,
        'table_name' => "civicrm_value_srm_jolt_company_geography",
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_geography_CustomField_eic_jolt_headquarterCountry',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_geography',
        'name' => 'eic_jolt_headquarterCountry',
        'label' => E::ts('Headquarter Country'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('ISO country of HQ'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "headquarterCountry",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_geography_CustomField_eic_jolt_headquarterCity',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_geography',
        'name' => 'eic_jolt_headquarterCity',
        'label' => E::ts('Headquarter City'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('HQ city'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "headquarterCity",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_geography_CustomField_eic_jolt_headquarterRegion',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_geography',
        'name' => 'eic_jolt_headquarterRegion',
        'label' => E::ts('Headquarter Region'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Macro region (full text)'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "headquarterRegion",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
