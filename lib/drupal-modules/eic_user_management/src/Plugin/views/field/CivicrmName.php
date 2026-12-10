<?php

declare(strict_types=1);

namespace Drupal\eic_user_management\Plugin\views\field;

use Drupal\Core\Database\Connection;
use Drupal\views\Attribute\ViewsField;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Shows "first last" of the CiviCRM contact linked to a Drupal user.
 *
 */
#[ViewsField('eic_civicrm_name')]
class CivicrmName extends FieldPluginBase {

  /**
   * Names keyed by Drupal uid, loaded once per result set.
   *
   * @var array<int, string>
   */
  protected array $names = [];

  protected Connection $database;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->database = $container->get('database');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    // Computed field: nothing to add to the main query.
  }

  /**
   * {@inheritdoc}
   */
  public function preRender(&$values) {
    parent::preRender($values);
    $uids = [];
    foreach ($values as $row) {
      if (isset($row->uid)) {
        $uids[] = (int) $row->uid;
      }
    }
    if (!$uids || !$this->database->schema()->tableExists('civicrm_uf_match')) {
      return;
    }
    $query = $this->database->select('civicrm_uf_match', 'm');
    $query->join('civicrm_contact', 'c', 'c.id = m.contact_id');
    $query->fields('m', ['uf_id'])
      ->fields('c', ['first_name', 'last_name'])
      ->condition('m.uf_id', $uids, 'IN');
    foreach ($query->execute() as $record) {
      $this->names[(int) $record->uf_id] = trim($record->first_name . ' ' . $record->last_name);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    return $this->sanitizeValue($this->names[(int) ($values->uid ?? 0)] ?? '');
  }

}
