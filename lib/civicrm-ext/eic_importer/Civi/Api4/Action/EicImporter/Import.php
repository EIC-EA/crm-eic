<?php

namespace Civi\Api4\Action\EicImporter;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * Import a CSV file through a registered helper.
 *
 * @method $this setHelper(string|array $helper)
 * @method string|array getHelper()
 * @method $this setFile(string $file)
 * @method string getFile()
 * @method $this setDelimiter(?string $delimiter)
 * @method string|null getDelimiter()
 *
 * @package Civi\Api4\Action\EicImporter
 */
class Import extends AbstractAction {

  /**
   * Name of a helper registered via hook_civicrm_eic_importer_helpers.
   * Several names (array or comma separated) are chained in sequence.
   *
   * @var string|string[]
   * @required
   */
  protected $helper;

  /**
   * Path to the CSV file on the server.
   *
   * @var string
   * @required
   */
  protected $file;

  /**
   * Field delimiter. Auto-detected when empty.
   *
   * @var string|null
   */
  protected $delimiter;

  /**
   * @param \Civi\Api4\Generic\Result $result
   *
   * @throws \CRM_Core_Exception
   */
  public function _run(Result $result) {
    $result[] = \CRM_EicImporter_Runner::run($this->helper, $this->file, $this->delimiter ?: NULL);
  }

}
