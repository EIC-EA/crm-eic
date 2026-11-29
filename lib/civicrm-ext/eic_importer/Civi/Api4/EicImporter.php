<?php

namespace Civi\Api4;

use Civi\Api4\Generic\AbstractEntity;
use Civi\Api4\Generic\BasicGetFieldsAction;

/**
 * EicImporter entity.
 *
 * Provides the "import" action, which reads a CSV file and calls a registered
 * helper on each row.
 *
 * @searchable none
 * @package Civi\Api4
 */
class EicImporter extends AbstractEntity {

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Action\EicImporter\Import
   */
  public static function import($checkPermissions = TRUE) {
    return (new \Civi\Api4\Action\EicImporter\Import(static::getEntityName(), __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Generic\BasicGetFieldsAction
   */
  public static function getFields($checkPermissions = TRUE) {
    return (new BasicGetFieldsAction(static::getEntityName(), __FUNCTION__, function () {
      return [
        ['name' => 'helper', 'title' => 'Helper name', 'data_type' => 'String', 'required' => TRUE],
        ['name' => 'file', 'title' => 'CSV file path', 'data_type' => 'String', 'required' => TRUE],
        ['name' => 'delimiter', 'title' => 'Delimiter', 'data_type' => 'String', 'required' => FALSE],
      ];
    }))->setCheckPermissions($checkPermissions);
  }

  /**
   * @return array
   */
  public static function permissions() {
    return [
      'import' => ['administer CiviCRM'],
      'getFields' => ['access CiviCRM'],
    ];
  }

}
