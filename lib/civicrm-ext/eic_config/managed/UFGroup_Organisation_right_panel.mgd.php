<?php
use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'UFGroup_Organisation_right_panel',
    'entity' => 'UFGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'Organisation_right_panel',
        'group_type' => ['Contact', 'EIC_Awardee', 'Investor'],
        'title' => E::ts('Organisation right panel'),
        'frontend_title' => E::ts('Organisation right panel'),
        'is_update_dupe' => TRUE,
        'created_date' => '2026-12-03 15:15:30',
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'UFGroup_Organisation_right_panel_UFField_1',
    'entity' => 'UFField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'uf_group_id.name' => 'Organisation_right_panel',
        'field_name' => 'contact_sub_type',
        'label' => E::ts('Contact Subtype'),
        'field_type' => 'Contact',
      ],
    ],
  ],
  [
    'name' => 'UFGroup_Organisation_right_panel_UFField_2',
    'entity' => 'UFField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'uf_group_id.name' => 'Organisation_right_panel',
        'field_name' => 'custom_35',
        'label' => E::ts('EIC Programme'),
        'field_type' => 'EIC_Awardee',
      ],
    ],
  ],
  [
    'name' => 'UFGroup_Organisation_right_panel_UFField_3',
    'entity' => 'UFField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'uf_group_id.name' => 'Organisation_right_panel',
        'field_name' => 'custom_34',
        'label' => E::ts('PIC'),
        'field_type' => 'Investor',
      ],
    ],
  ],
  [
    'name' => 'UFGroup_Organisation_right_panel_UFField_4',
    'entity' => 'UFField',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'uf_group_id.name' => 'Organisation_right_panel',
        'field_name' => 'custom_92',
        'help_post' => E::ts('From the EIC VM Fundraising Assessment EU-Survey.'),
        'label' => E::ts('Dealroom Profile'),
        'field_type' => 'EIC_Awardee',
      ],
    ],
  ],
];
