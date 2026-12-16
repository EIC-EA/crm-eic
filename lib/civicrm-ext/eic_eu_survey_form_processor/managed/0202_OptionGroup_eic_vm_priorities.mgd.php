<?php
use CRM_EicEuSurveyFormProcessor_ExtensionUtil as E;

return [
  [
    'name' => 'OptionGroup_eic_vm_priorities',
    'entity' => 'OptionGroup',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'eic_vm_priorities',
        'title' => E::ts('VM Fundraising Priorities'),
        'description' => E::ts('Priorities offered by the EIC VM Fundraising Assessment EU-Survey (respondent selects one or two).'),
        'option_value_fields' => ['name', 'label', 'description'],
        'is_reserved' => TRUE,
        'is_active' => TRUE,
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Product_Development_Technical_M',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_1', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Product Development / Technical Milestones'),
        'value' => 'Product Development / Technical Milestones',
        'name' => 'Product_Development_Technical_M',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Customer_Acquisition_Sales_Grow',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_2', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Customer Acquisition / Sales Growth'),
        'value' => 'Customer Acquisition / Sales Growth',
        'name' => 'Customer_Acquisition_Sales_Grow',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Team_Hiring_Talent_Acquisition',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_3', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Team Hiring / Talent Acquisition'),
        'value' => 'Team Hiring / Talent Acquisition',
        'name' => 'Team_Hiring_Talent_Acquisition',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Securing_Key_Partnerships',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_4', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Securing Key Partnerships'),
        'value' => 'Securing Key Partnerships',
        'name' => 'Securing_Key_Partnerships',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Extending_the_Cash_Runway',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_5', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Extending the Cash Runway'),
        'value' => 'Extending the Cash Runway',
        'name' => 'Extending_the_Cash_Runway',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Optimizing_Corporate_Model_Unit',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_6', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Optimizing Corporate Model / Unit Economics'),
        'value' => 'Optimizing Corporate Model / Unit Economics',
        'name' => 'Optimizing_Corporate_Model_Unit',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_IP_Protection_Filing',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_7', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('IP Protection / Filing'),
        'value' => 'IP Protection / Filing',
        'name' => 'IP_Protection_Filing',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Regulatory_Compliance_Certifica',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_8', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Regulatory Compliance / Certification'),
        'value' => 'Regulatory Compliance / Certification',
        'name' => 'Regulatory_Compliance_Certifica',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Financial_Planning_Forecasting',
    'entity' => 'OptionValue',
    'replaces' => ['module' => 'eic_eu_survey_form_processor', 'name' => 'OptionValue_eic_vm_priorities_9', 'entity' => 'OptionValue'],
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Financial Planning / Forecasting'),
        'value' => 'Financial Planning / Forecasting',
        'name' => 'Financial_Planning_Forecasting',
        'is_active' => TRUE,
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Closing_the_Current_Funding_Round',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Closing the Current Funding Round'),
        'value' => 'Closing the Current Funding Round',
        'name' => 'Closing the Current Funding Round',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_Optimizing_Business_Model_Unit_Economics',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('Optimizing Business Model / Unit Economics'),
        'value' => 'Optimizing Business Model / Unit Economics',
        'name' => 'Optimizing Business Model / Unit Economics',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],
  [
    'name' => 'OptionGroup_eic_vm_priorities_OptionValue_IP_Strategy_Patent_Filing',
    'entity' => 'OptionValue',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'option_group_id.name' => 'eic_vm_priorities',
        'label' => E::ts('IP Strategy / Patent Filing'),
        'value' => 'IP Strategy / Patent Filing',
        'name' => 'IP Strategy / Patent Filing',
      ],
      'match' => [
        'option_group_id',
        'name',
        'value',
      ],
    ],
  ],  
];
