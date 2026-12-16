<?php

use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'RelationshipType_EIC_Investment_Adviser',
    'entity' => 'RelationshipType',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name_a_b' => 'EIC_Investment_Adviser_For',
        'label_a_b' => 'EIC Investment Associate for',
        'name_b_a' => 'EIC_Investment_Adviser_Is',
        'label_b_a' => 'EIC Investment Associate is',
        'description' => 'EIC Investment Adviser is',
        'contact_type_a'=> 'Individual',
        'contact_type_b'=> 'Organization',
        'description' => 'EIC service provider who supports the sourcing, preparation, and matching of EIC-backed companies with relevant investors under the EIC Business Acceleration Services VentureMatch Programme',
        'weight' => 23,
      ],
      'match' => [
        'name_a_b',
        'name_b_a',
      ],
    ],
  ],
];