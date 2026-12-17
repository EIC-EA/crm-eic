<?php
use CRM_NcConfig_ExtensionUtil as E;

return [
  'type' => 'search',
  'title' => E::ts('Jolt Data'),
  'description' => E::ts('Jolt Data'),
  'placement' => [
    'contact_summary_tab',
  ],
  'placement_weight' => 1000,
  'icon' => 'fa-list-alt',
];
