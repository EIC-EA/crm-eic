<?php

/**
 * Contract for eic_importer helpers.
 */
interface CRM_EicImporter_HelperInterface {

  /**
   * Import one item (one CSV row).
   *
   * @param array $params
   *   Values to import, keyed by CSV column header. Passed by reference:
   *   a helper may modify the item (e.g. add 'contact_id') and the changes
   *   are seen by the next helpers in the chain.
   *
   * @return mixed
   *   A value describing the outcome of the import of the item.
   *   Throwing an exception marks the item as failed and stops the chain.
   */
  public function processItem(&$params);

}
