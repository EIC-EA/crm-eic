<?php

use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'RelationshipType_EIC_Founder',
    'entity' => 'RelationshipType',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name_a_b' => 'EIC_Founder_Of',
        'label_a_b' => 'EIC Founder of',
        'name_b_a' => 'EIC_Founder_Is',
        'label_b_a' => 'EIC Founder is',
        'contact_type_a' => 'Individual',
        'contact_type_b' => 'Organization',
        'weight' => 26,
      ],
      'match' => [
        'name_a_b',
        'name_b_a',
      ],
    ],
  ],
];