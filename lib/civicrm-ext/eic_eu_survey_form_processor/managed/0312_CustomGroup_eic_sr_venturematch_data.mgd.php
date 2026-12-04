<?php
use CRM_EicEuSurveyFormProcessor_ExtensionUtil as E;

return [
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data',
    'entity' => 'CustomGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'eic_sr_venturematch_data',
        'title' => E::ts('EIC VentureMatch Service Request'),
        'extends' => 'Case',
        'extends_entity_column_value:name' => ['eic_sr_venturematch'],
        'weight' => 28,
        'collapse_adv_display' => TRUE,
        'table_name' => 'civicrm_value_srm_sr_venturematch',
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data_CustomField_EU_Survey_Activity',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'EU_Survey_Activity',
        'label' => E::ts('EU Survey (activity)'),
        'data_type' => 'EntityReference',
        'html_type' => 'Autocomplete-Select',
        'is_view' => TRUE,
        'fk_entity' => 'Activity',
        'column_name' => 'eu_survey_activity',
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data_CustomField_fundraising_support',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'fundraising_support_needed',
        'label' => E::ts('What fundraising support do you need most?'),
        'html_type' => 'Text',
        'is_view' => TRUE,
        'text_length' => 255,
        'column_name' => 'fundraising_support_needed',
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data_CustomField_fundraising_within',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'fundraising_within',
        'label' => E::ts('Fundraising within'),
        'html_type' => 'Text',
        'help_post' => E::ts('Definition: the timeframe within which the beneficiary intends to fundraise. Source: Form processor (EU-Survey answer "Are you fundraising within:"). Format: free text as provided by the survey. Used for: EIC VentureMatch service request context.'),
        'is_view' => TRUE,
        'text_length' => 255,
        'column_name' => 'fundraising_within',
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data_CustomField_How_did_you_learn_about_Venture_Match_',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'How_did_you_learn_about_Venture_Match_',
        'label' => 'Recommended by',
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'text_length' => 255,
        'note_columns' => 60,
        'note_rows' => 4,
        'column_name' => 'vm_source',
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
  [
    'name' => 'CustomGroup_eic_sr_venturematch_data_CustomField_Days_since_the_last_status_change',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'Days_since_the_last_status_change',
        'label' => 'Days since the last status change',
        'data_type:name' => 'Integer',
        'html_type:name' => 'Single-line input field (text or numeric)',
        'is_view' => TRUE,
        'text_length' => 255,
        'note_columns' => 60,
        'note_rows' => 4,
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
