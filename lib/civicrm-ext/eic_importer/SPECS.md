Eic Import is a civiCRM extension that imports data into CiviCRM.
It calls helper classes to import the items to be imported.
Eic Import declares a hook called hook_civicrm_eic_importer_helpers(&$helpers).
helpers is an array that contains

  $helpers[] = [
    'class' => 'CRM_Eic_Importer_Helper',
    'label' => E::ts('Example helper'),
    'name' => 'Eic_Importer_Example',
  ];

Helper classes implement processItem($params) where
$params is a array of values to be imported
processItem returns a value depending on the result of the import of the item.

Helpers can be chained so that they are executed in sequence.
It will allow to call several helpers on a single item.
Each helper can modify the item.
If one helper fails then the next helpers are not executed.

EIc Import declares several api4 actions.
For all actions, the helpers parameter is the comma separated list of helpers names.

Eic Import exposes several api4 entities and actions:
- EicImporterCSVPath.put : processes a CSV file based on filepath parameter
- EIcImporterJsonString.put : processes a JSON Array of items