<?php
use CRM_NcConfig_ExtensionUtil as E;

return [
  [
    'name' => 'CustomGroup_JOLT_company_financials',
    'entity' => 'CustomGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'JOLT_company_financials',
        'title' => E::ts('Company — financials'),
        'extends' => 'Organization',
        'extends_entity_column_value' => ['EIC_Awardee', 'Investor'],
        'weight' => 37,
        'collapse_adv_display' => TRUE,
        'table_name' => "civicrm_value_srm_jolt_company_financials",
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_financials_CustomField_eic_jolt_revenuesMin',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_financials',
        'name' => 'eic_jolt_revenuesMin',
        'label' => E::ts('Minimum Revenue'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Minimum Revenue'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "revenuesMin",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_financials_CustomField_eic_jolt_revenuesMax',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_financials',
        'name' => 'eic_jolt_revenuesMax',
        'label' => E::ts('Maximum Revenue'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Maximum Revenue'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "revenuesMax",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_financials_CustomField_eic_jolt_profitsMin',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_financials',
        'name' => 'eic_jolt_profitsMin',
        'label' => E::ts('Minimum Profit'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Minimum Profit'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "profitsMin",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_financials_CustomField_eic_jolt_profitsMax',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_financials',
        'name' => 'eic_jolt_profitsMax',
        'label' => E::ts('Maximum Profit'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Maximum Profit'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "profitsMax",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
