<?php

namespace Civi\Api4;

use Civi\Api4\Generic\AbstractEntity;
use Civi\Api4\Generic\BasicGetFieldsAction;

/**
 * EicImporterCSVPath entity.
 *
 * "put" processes a CSV file, given its path, through a chain of helpers.
 *
 * @searchable none
 * @package Civi\Api4
 */
class EicImporterCSVPath extends AbstractEntity {

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Action\EicImporterCSVPath\Put
   */
  public static function put($checkPermissions = TRUE) {
    return (new \Civi\Api4\Action\EicImporterCSVPath\Put(static::getEntityName(), __FUNCTION__))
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
        ['name' => 'filepath', 'title' => 'CSV file path', 'data_type' => 'String', 'required' => TRUE],
        ['name' => 'delimiter', 'title' => 'Delimiter', 'data_type' => 'String', 'required' => FALSE],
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
