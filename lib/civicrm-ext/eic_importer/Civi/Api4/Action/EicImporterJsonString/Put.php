<?php

namespace Civi\Api4\Action\EicImporterJsonString;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;

/**
 * Process a JSON array of items through a chain of helpers.
 *
 * @method $this setHelpers(string $helpers)
 * @method string getHelpers()
 * @method $this setJson(string $json)
 * @method string getJson()
 *
 * @package Civi\Api4\Action\EicImporterJsonString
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
   * JSON array of items, e.g. [{"PIC": "123"}, {"PIC": "456"}].
   *
   * @var string
   * @required
   */
  protected $json;

  /**
   * @param \Civi\Api4\Generic\Result $result
   *
   * @throws \CRM_Core_Exception
   */
  public function _run(Result $result) {
    try {
      $items = json_decode($this->json, TRUE, 512, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $e) {
      throw new \CRM_Core_Exception('Invalid JSON: ' . $e->getMessage());
    }
    if (!is_array($items) || ($items && !array_is_list($items))) {
      throw new \CRM_Core_Exception('JSON must be an array of items.');
    }
    $result[] = \CRM_EicImporter_Runner::runItems($this->helpers, $items);
  }

}
