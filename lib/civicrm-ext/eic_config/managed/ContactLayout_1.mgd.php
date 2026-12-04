<?php
use CRM_EicConfig_ExtensionUtil as E;

return [
  [
    'name' => 'ContactLayout_1',
    'entity' => 'ContactLayout',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'label' => E::ts('VentureMatch - EIC Awardee Organisation'),
        'contact_type' => 'Organization',
        'contact_sub_type' => [
          'EIC_Awardee',
          'EIC_Organisation',
        ],
        'groups:name' => [],
        'weight' => 1,
        'blocks' => [
          [
            [
              [
                'name' => 'profile.VentureMatch_EIC_Awardee_information',
                'title' => E::ts('VentureMatch EIC Awardee information'),
                'collapsible' => FALSE,
                'collapsed' => FALSE,
                'showTitle' => FALSE,
              ],
              [
                'name' => 'core.Website',
                'title' => E::ts('Website'),
              ],
            ],
            [
              [
                'name' => 'profile.Organisation_right_panel',
                'title' => E::ts('Organisation right panel'),
                'collapsible' => FALSE,
                'collapsed' => FALSE,
                'showTitle' => FALSE,
              ],
            ],
          ],
          [
            [
              [
                'name' => 'afform_search.afsearchVentureMatchServiceRequestSummary',
                'title' => E::ts('VentureMatch Service request summary'),
                'collapsible' => TRUE,
                'collapsed' => FALSE,
              ],
              [
                'name' => 'afform_search.afsearchActivities',
                'title' => E::ts('Activities'),
                'collapsible' => TRUE,
                'collapsed' => TRUE,
                'showTitle' => FALSE,
              ],
            ],
          ],
          [
            [],
            [],
          ],
          [
            [],
          ],
          [
            [
              [
                'name' => 'profile.EIC_VentureMatch_Main_information_Left',
                'title' => E::ts('EIC VentureMatch Main information'),
                'collapsible' => FALSE,
                'collapsed' => FALSE,
                'showTitle' => TRUE,
                'related_rel' => '',
              ],
            ],
            [
              [
                'name' => 'custom.VentureMatch_Fields',
                'title' => E::ts('VentureMatch Analysis'),
                'collapsible' => FALSE,
                'collapsed' => FALSE,
                'showTitle' => TRUE,
              ],
            ],
          ],
          [
            [],
            [],
          ],
          [
            [
              [
                'name' => 'profile.EIC_VentureMatch_Fundraising_Snapshot',
                'title' => E::ts('EIC VentureMatch Fundraising Snapshot'),
                'collapsible' => TRUE,
                'collapsed' => TRUE,
                'showTitle' => FALSE,
              ],
            ],
            [
              [
                'name' => 'profile.EIC_VentureMatch_Fundraising_Documents',
                'title' => E::ts('EIC VentureMatch Fundraising Documents'),
                'collapsible' => TRUE,
                'collapsed' => TRUE,
                'showTitle' => FALSE,
              ],
            ],
          ],
          [
            [
              [
                'name' => 'custom.EU_Survey_Company_Data',
                'title' => E::ts('KAM Onboarding Assessment'),
                'collapsible' => TRUE,
                'collapsed' => TRUE,
                'showTitle' => FALSE,
              ],
            ],
            [
              [
                'name' => 'custom.EIC_Awardee_Additionnal_Information',
                'title' => E::ts('EIC Awardee Additional Information'),
                'collapsible' => TRUE,
                'collapsed' => TRUE,
                'showTitle' => FALSE,
              ],
            ],
          ],
          [
            [],
            [],
          ],
          [
            [
              [
                'name' => 'afform_search.afsearchEICVentureMatchEngagement',
                'title' => E::ts('EIC VentureMatch Engagement'),
                'collapsible' => FALSE,
                'collapsed' => FALSE,
                'showTitle' => FALSE,
              ],
            ],
          ],
        ],
        'tabs' => [
          [
            'id' => 'summary',
            'is_active' => TRUE,
          ],
          [
            'id' => 'note',
            'is_active' => TRUE,
          ],
          [
            'id' => 'e_i_c_venture_match_engagement',
            'is_active' => TRUE,
          ],
          [
            'id' => 'e_i_c_details',
            'is_active' => TRUE,
          ],
          [
            'id' => 'venture_match_mail',
            'is_active' => TRUE,
          ],
          [
            'id' => 'mailing',
            'is_active' => FALSE,
          ],
          [
            'id' => 'case',
            'is_active' => TRUE,
          ],
          [
            'id' => 'activity',
            'is_active' => TRUE,
          ],
          [
            'id' => 'rel',
            'is_active' => TRUE,
          ],
          [
            'id' => 'group',
            'is_active' => TRUE,
          ],
          [
            'id' => 'tag',
            'is_active' => TRUE,
          ],
          [
            'id' => 'calendar',
            'is_active' => TRUE,
          ],
          [
            'id' => 'engagement',
            'is_active' => FALSE,
          ],
          [
            'id' => 'log',
            'is_active' => TRUE,
          ],
          [
            'id' => 'contacts1',
            'is_active' => FALSE,
          ],
          [
            'id' => 'service_requests',
            'is_active' => FALSE,
          ],
        ],
        'settings' => [
          'sub_type_operator' => 'OR',
        ],
      ],
    ],
  ],
];
