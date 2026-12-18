<?php
use CRM_NcConfig_ExtensionUtil as E;

return [
  [
    'name' => 'CustomGroup_JOLT_company_workforce',
    'entity' => 'CustomGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'JOLT_company_workforce',
        'title' => E::ts('Company — workforce'),
        'extends' => 'Organization',
        'extends_entity_column_value' => ['EIC_Awardee', 'Investor'],
        'weight' => 36,
        'collapse_adv_display' => TRUE,
        'table_name' => "civicrm_value_srm_jolt_company_workforce",
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_workforce_CustomField_eic_jolt_employeeCount',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_workforce',
        'name' => 'eic_jolt_employeeCount',
        'label' => E::ts('Employee Count'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Reconciled current headcount'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "employeeCount",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_JOLT_company_workforce_CustomField_eic_jolt_employeeRange',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'JOLT_company_workforce',
        'name' => 'eic_jolt_employeeRange',
        'label' => E::ts('Employee Range'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'help_pre' => E::ts('Min/max range when an exact figure is not available'),
        'text_length' => 1024,
        'note_columns' => 60,
        'note_rows' => 4,
        "column_name" => "employeeRange",
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
