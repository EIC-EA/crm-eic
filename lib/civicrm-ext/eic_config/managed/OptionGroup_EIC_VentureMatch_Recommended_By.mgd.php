<?php
use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By',
    'entity' => 'OptionGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'EIC_VentureMatch_Recommended_By',
        'title' => E::ts('EIC VentureMatch Recommended By'),
        'description' => E::ts('Recommendation option linked to venturematch service request'),
        'data_type' => 'String',
        'is_reserved' => FALSE,
        'option_value_fields' => ['name', 'label', 'description'],
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Referral_Key_Account_Manager_',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Referral (Key Account Manager)'),
        'value' => 'Referral (Key Account Manager)',
        'name' => 'Referral (Key Account Manager)',
        'description' => E::ts('<p>Recommendation is coming from the Key Account Manager</p>'),
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Referral_EIB',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Referral EIB'),
        'value' => 'Referral EIB',
        'name' => 'Referral EIB',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Referral_other_Tech2Market_TUM_accelerator_etc_',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Referral other (Tech2Market, TUM accelerator etc)'),
        'value' => 'Referral other (Tech2Market, TUM accelerator etc)',
        'name' => 'Referral other (Tech2Market, TUM accelerator etc)',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Contacted_by_VentureMatch_following_an_event',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Contacted by VentureMatch following an event'),
        'value' => 'Contacted by VentureMatch following an event',
        'name' => 'Contacted by VentureMatch following an event',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Found_VentureMatch_online_e_g_website_newsletter_',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Found VentureMatch online (e.g., website, newsletter)'),
        'value' => 'Found VentureMatch online (e.g., website, newsletter)',
        'name' => 'Found VentureMatch online (e.g., website, newsletter)',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_EIC_VentureMatch_Recommended_By_OptionValue_Other_please_specify_',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Other (please specify)'),
        'value' => 'Other (please specify)',
        'name' => 'Other (please specify)',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'CustomField_EIC_VentureMatch_Recommended_By',
    'entity' => 'CustomField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'custom_group_id.name' => 'eic_sr_venturematch_data',
        'name' => 'EIC_VentureMatch_Recommended_By',
        'label' => E::ts('Recommended By'),
        'data_type:name' => 'Alphanumeric',
        'html_type:name' => 'Drop-down (select list)',
        'is_required' => TRUE,
        'weight' => 4,
        'text_length' => 255,
        'note_columns' => 60,
        'note_rows' => 4,
        'option_group_id.name' => 'EIC_VentureMatch_Recommended_By',
        'column_name' => 'vm_recommended_by',
      ],
      'match' => [
        'name',
        'custom_group_id',
      ],
    ],
  ],
];
