<?php

namespace Civi\Api4;

use Civi\Api4\Generic\AbstractEntity;
use Civi\Api4\Generic\BasicGetFieldsAction;

/**
 * EicImporterJsonString entity.
 *
 * "put" processes a JSON array of items through a chain of helpers.
 *
 * @searchable none
 * @package Civi\Api4
 */
class EicImporterJsonString extends AbstractEntity {

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Action\EicImporterJsonString\Put
   */
  public static function put($checkPermissions = TRUE) {
    return (new \Civi\Api4\Action\EicImporterJsonString\Put(static::getEntityName(), __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Generic\BasicGetFieldsAction
   */
  public static function getFields($checkPermissions = TRUE) {
    return (new BasicGetFieldsAction(static::getEntityName(), __FUNCTION__, function () {
      return [
        ['name' => 'helpers', 'title' => 'Helpers (comma separated)', 'data_type' => 'String', 'required' => TRUE],
        ['name' => 'json', 'title' => 'JSON array of items', 'data_type' => 'Text', 'required' => TRUE],
      ];
    }))->setCheckPermissions($checkPermissions);
  }

  /**
   * @return array
   */
  public static function permissions() {
    return [
      'put' => ['administer CiviCRM'],
      'getFields' => ['access CiviCRM'],
    ];
  }

}
