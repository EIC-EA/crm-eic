<?php
use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'RelationshipType_AutoLinked',
    'entity' => 'RelationshipType',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name_a_b' => 'EIC_AutoLinked_To',
        'label_a_b' => E::ts('Auto-linked to (via domain)'),
        'name_b_a' => 'EIC_Has_AutoLinked',
        'label_b_a' => E::ts('Has auto-linked contact (via domain)'),
        'description' => E::ts('Automatically created by matching the individual\'s email domain to the organization domain. Role/status is unverified.'),
        'contact_type_a' => 'Individual',
        'contact_type_b' => 'Organization',
      ],
      'match' => ['name_a_b', 'name_b_a'],
    ],
  ],
];
