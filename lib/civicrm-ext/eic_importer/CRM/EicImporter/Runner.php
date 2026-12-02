<?php

/**
 * Runs a chain of helpers on items coming from a CSV file or a list of items.
 */
class CRM_EicImporter_Runner {

  /**
   * Run a helper chain over every row of a CSV file.
   *
   * @param string|string[] $helpers
   *   Comma separated list (or array) of helper names, executed in order.
   * @param string $file
   *   Path to the CSV file. The first row holds the column headers.
   * @param string|null $delimiter
   *   Field delimiter. Auto-detected (; , tab) from the header line when NULL.
   *
   * @return array
   *   See runItems().
   *
   * @throws \CRM_Core_Exception
   */
  public static function runCsv($helpers, string $file, ?string $delimiter = NULL): array {
    $chain = self::buildChain($helpers);

    if (!is_file($file) || !is_readable($file)) {
      throw new \CRM_Core_Exception("CSV file not found or not readable: {$file}");
    }
    $handle = fopen($file, 'r');
    if ($handle === FALSE) {
      throw new \CRM_Core_Exception("Unable to open CSV file: {$file}");
    }

    try {
      return self::process($chain, self::readCsv($handle, $file, $delimiter));
    }
    finally {
      fclose($handle);
    }
  }

  /**
   * Run a helper chain over a list of items.
   *
   * @param string|string[] $helpers
   *   Comma separated list (or array) of helper names, executed in order.
   * @param array[] $items
   *   List of items; each item is an array of values.
   *
   * @return array
   *   ['helpers' => string, 'total' => int, 'success' => int, 'failed' => int,
   *    'results' => [['line' => int, 'result' => array]],
   *    'errors' => [['line' => int, 'helper' => string, 'error' => string]]]
   *   'line' is the CSV line number, or the 1-based position of the item.
   *
   * @throws \CRM_Core_Exception
   */
  public static function runItems($helpers, array $items): array {
    $chain = self::buildChain($helpers);
    $generator = (function () use ($items) {
      $position = 0;
      foreach ($items as $item) {
        $position++;
        yield $position => $item;
      }
    })();
    return self::process($chain, $generator);
  }

  /**
   * Execute the chain on each item. The first failing helper stops the
   * remaining helpers for that item; the import continues with the next item.
   *
   * @param \CRM_EicImporter_HelperInterface[] $chain
   * @param iterable $items
   *   line => item
   */
  protected static function process(array $chain, iterable $items): array {
    $summary = [
      'helpers' => implode(',', array_keys($chain)),
      'total' => 0,
      'success' => 0,
      'failed' => 0,
      'results' => [],
      'errors' => [],
    ];

    foreach ($items as $line => $item) {
      $summary['total']++;
      $itemResults = [];
      $current = NULL;
      try {
        if (!is_array($item)) {
          throw new \CRM_Core_Exception('Item must be an object/array of values.');
        }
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
        // Interpolated here: the Drupal log writer does not fill PSR-3 placeholders.
        \Civi::log()->error(sprintf(
          'eic_importer: helper %s failed on item %s: %s',
          $current,
          $line,
          $e->getMessage()
        ));
      }
    }

    return $summary;
  }

  /**
   * Yield line => item (keyed by header) for each non blank CSV row.
   *
   * @param resource $handle
   */
  protected static function readCsv($handle, string $file, ?string $delimiter): \Generator {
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
      if ($row === [NULL] || count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
        continue;
      }
      $row = array_pad($row, count($headers), '');
      $item = [];
      foreach ($headers as $i => $header) {
        $item[$header] = trim((string) $row[$i]);
      }
      yield $line => $item;
    }
  }

  /**
   * @param string|string[] $helpers
   * @return array<string, \CRM_EicImporter_HelperInterface>
   * @throws \CRM_Core_Exception
   */
  protected static function buildChain($helpers): array {
    $names = is_array($helpers) ? $helpers : explode(',', (string) $helpers);
    $names = array_values(array_filter(array_map('trim', $names), 'strlen'));
    if (!$names) {
      throw new \CRM_Core_Exception('At least one helper is required.');
    }
    $chain = [];
    foreach ($names as $name) {
      $chain[$name] = self::instantiateHelper($name);
    }
    return $chain;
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
