<?php

/**
 * Reads a CSV file and calls a helper's processItem() on each row.
 */
class CRM_EicImporter_Runner {

  /**
   * Run a helper over every row of a CSV file.
   *
   * @param string|string[] $helperName
   *   The 'name' of a helper registered via hook_civicrm_eic_importer_helpers,
   *   or several names (array or comma separated) to chain them in order.
   * @param string $file
   *   Path to the CSV file. The first row holds the column headers.
   * @param string|null $delimiter
   *   Field delimiter. Auto-detected (; , tab) from the header line when NULL.
   *
   * @return array
   *   ['helper' => string, 'total' => int, 'success' => int, 'failed' => int,
   *    'results' => [['line' => int, 'result' => mixed]],
   *    'errors' => [['line' => int, 'error' => string]]]
   *
   * @throws \CRM_Core_Exception
   */
  public static function run($helperName, string $file, ?string $delimiter = NULL): array {
    // Accept a single name, a comma separated list, or an array: a chain.
    $names = is_array($helperName) ? $helperName : explode(',', (string) $helperName);
    $names = array_values(array_filter(array_map('trim', $names), 'strlen'));
    if (!$names) {
      throw new \CRM_Core_Exception('At least one helper is required.');
    }
    $chain = [];
    foreach ($names as $name) {
      $chain[$name] = self::instantiateHelper($name);
    }
    $helperName = implode(',', $names);

    if (!is_file($file) || !is_readable($file)) {
      throw new \CRM_Core_Exception("CSV file not found or not readable: {$file}");
    }
    $handle = fopen($file, 'r');
    if ($handle === FALSE) {
      throw new \CRM_Core_Exception("Unable to open CSV file: {$file}");
    }

    $summary = [
      'helper' => $helperName,
      'total' => 0,
      'success' => 0,
      'failed' => 0,
      'results' => [],
      'errors' => [],
    ];

    try {
      $firstLine = fgets($handle);
      if ($firstLine === FALSE) {
        throw new \CRM_Core_Exception("CSV file is empty: {$file}");
      }
      // Strip a UTF-8 BOM.
      $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
      $delimiter = $delimiter ?? self::detectDelimiter($firstLine);
      $headers = array_map('trim', str_getcsv(rtrim($firstLine, "\r\n"), $delimiter, '"', ''));

      $line = 1;
      while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== FALSE) {
        $line++;
        // Skip blank lines.
        if ($row === [NULL] || count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
          continue;
        }
        $summary['total']++;

        $row = array_pad($row, count($headers), '');
        $item = [];
        foreach ($headers as $i => $header) {
          $item[$header] = trim((string) $row[$i]);
        }

        // Run the chain in sequence. Helpers receive the item by reference and
        // may modify it. The first failure stops the remaining helpers.
        $itemResults = [];
        $current = NULL;
        try {
          foreach ($chain as $name => $helper) {
            $current = $name;
            $itemResults[$name] = $helper->processItem($item);
          }
          $summary['results'][] = ['line' => $line, 'result' => $itemResults];
          $summary['success']++;
        }
        catch (\Throwable $e) {
          $summary['failed']++;
          $summary['errors'][] = [
            'line' => $line,
            'helper' => $current,
            'error' => $e->getMessage(),
          ];
          \Civi::log()->error('eic_importer: helper {helper} failed on line {line}: {msg}', [
            'helper' => $current,
            'line' => $line,
            'msg' => $e->getMessage(),
          ]);
        }
      }
    }
    finally {
      fclose($handle);
    }

    return $summary;
  }

  /**
   * @throws \CRM_Core_Exception
   */
  protected static function instantiateHelper(string $helperName): CRM_EicImporter_HelperInterface {
    $helpers = CRM_EicImporter_Hook::getHelpers();
    if (!isset($helpers[$helperName])) {
      throw new \CRM_Core_Exception("Unknown importer helper '{$helperName}'. Available: " . implode(', ', array_keys($helpers)));
    }
    $class = $helpers[$helperName]['class'];
    if (!class_exists($class)) {
      throw new \CRM_Core_Exception("Helper class {$class} does not exist.");
    }
    $helper = new $class();
    if (!$helper instanceof CRM_EicImporter_HelperInterface) {
      throw new \CRM_Core_Exception("Helper class {$class} must implement CRM_EicImporter_HelperInterface.");
    }
    return $helper;
  }

  protected static function detectDelimiter(string $headerLine): string {
    $best = ',';
    $max = 0;
    foreach ([';', ',', "\t"] as $candidate) {
      $count = substr_count($headerLine, $candidate);
      if ($count > $max) {
        $max = $count;
        $best = $candidate;
      }
    }
    return $best;
  }

}
