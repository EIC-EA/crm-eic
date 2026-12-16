<?php

namespace Civi\Api4\Action\EicImporterCSVPath;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * Process a CSV file through a chain of helpers.
 *
 * @method $this setHelpers(string $helpers)
 * @method string getHelpers()
 * @method $this setFilepath(string $filepath)
 * @method string getFilepath()
 * @method $this setDelimiter(?string $delimiter)
 * @method string|null getDelimiter()
 *
 * @package Civi\Api4\Action\EicImporterCSVPath
 */
class Put extends AbstractAction {

  /**
   * Comma separated list of helper names, executed in sequence.
   *
   * @var string
   * @required
   */
  protected $helpers;

  /**
   * Path to the CSV file on the server.
   *
   * @var string
   * @required
   */
  protected $filepath;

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
    $result[] = \CRM_EicImporter_Runner::runCsv($this->helpers, $this->filepath, $this->delimiter ?: NULL);
  }

}
