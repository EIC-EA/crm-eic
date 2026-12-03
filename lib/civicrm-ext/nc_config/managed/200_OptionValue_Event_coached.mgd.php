<?php
use CRM_NcConfig_ExtensionUtil as E;

return [
  [
    'name' => 'OptionValue_Event_coached',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'case_status',
        'label' => E::ts('Event Coached'),
        'value' => '18',
        'name' => 'Event coached',
        'grouping' => 'Opened',
        'weight' => 17,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
];
