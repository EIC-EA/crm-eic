<?php

/**
 * Collection of upgrade steps for eic_config.
 */
class CRM_EicConfig_Upgrader extends CRM_Extension_Upgrader_Base {
  /**
   * Enable one or more extensions by key.
   *
   * @param array $extensions List of extension keys to enable.
   * @return bool TRUE if all extensions were enabled, FALSE if any were unavailable.
   */
  private function enable_extension(array $extensions): bool {
    $statuses = \CRM_Extension_System::singleton()->getManager()->getStatuses();
    $all_enabled = TRUE;
    foreach ($extensions as $extension_name) {
      $this->ctx->log->info("Enabling {$extension_name} extension");
      if (isset($statuses[$extension_name])) {
        civicrm_api3('Extension', 'enable', ['keys' => $extension_name]);
      } else {
        $this->ctx->log->warning("{$extension_name} extension not available, skipping");
        $all_enabled = FALSE;
      }
    }
    return $all_enabled;
  }

  /**
   * Disable one or more extensions by key.
   *
   * @param array $extensions List of extension keys to enable.
   * @return bool TRUE if all extensions were enabled, FALSE if any were unavailable.
   */
  private function disable_extension(array $extensions): bool {
    $statuses = \CRM_Extension_System::singleton()->getManager()->getStatuses();
    $all_disabled = TRUE;
    foreach ($extensions as $extension_name) {
      $this->ctx->log->info("Disabling {$extension_name} extension");
      if (isset($statuses[$extension_name])) {
        civicrm_api3('Extension', 'disable', ['keys' => $extension_name]);
      } else {
        $this->ctx->log->warning("{$extension_name} extension not available, skipping");
        $all_enabled = FALSE;
      }
    }
    return $all_disabled;
  }

  /**
   * Enable the SES extension.
   */
  public function upgrade_1000(): bool {
    return $this->enable_extension(['ses']);
  }

  /**
   * Enable the CiviRules extension.
   */
  public function upgrade_1001(): bool {
    return $this->enable_extension(['org.civicoop.civirules']);
  }

  /**
   * Enable the Contact Layout Editor extension.
   */
  public function upgrade_1002(): bool {
    return $this->enable_extension(['org.civicrm.contactlayout']);
  }

  /**
   * Enable the Export Permission extension.
   */
  public function upgrade_1003(): bool {
    return $this->enable_extension(['net.ourpowerbase.exportpermission']);
  }

  /**
   * Enable the CiviMail extension.
   */
  public function upgrade_1004(): bool {
    return $this->enable_extension(['civi_mail']);
  }

  /**
   * Enable the AIP extension.
   */
  public function upgrade_1005(): bool {
    return $this->enable_extension(['aip']);
  }

  /**
   * Enable the CiviCalendar extension.
   */
  public function upgrade_1006(): bool {
    return $this->enable_extension(['com.agiliway.civicalendar']);
  }

  /**
   * Enable XCM, advimport and advimportformprocessor extensions.
   */
  public function upgrade_1007(): bool {
    return $this->enable_extension([
      'de.systopia.xcm',
      'advimport',
      'advimportformprocessor',
    ]);
  }

  /**
   * Enable the Signatures extension.
   */
  public function upgrade_1008(): bool {
    return $this->enable_extension(['de.systopia.signatures']);
  }

  /**
   * Enable the EIC Anonymiser extension.
   */
  public function upgrade_1009(): bool {
    return $this->enable_extension(['eic_anonymiser']);
  }

  /**
   * Enable the Chart Kit extension.
   */
  public function upgrade_1010(): bool {
    return $this->enable_extension(['chart_kit']);
  }
  
  /**
   * Rename the physical DB column of the EIC Awardee representative "eulogin"
   * custom field from the copy-paste leftover `funds_vintage_year` to `eulogin`,
   * preserving any existing data.
   *
   * The custom field's machine name has always been `eulogin`; only the
   * underlying `column_name` was wrong. The managed definition
   * (0400_CustomGroup_EIC_Awardee_representative.mgd.php) now declares
   * `column_name => 'eulogin'`, but a managed reconcile does not rename an
   * existing populated column, so this upgrader performs the ALTER TABLE.
   *
   * Idempotent and defensive:
   *  - resolves the table name from CiviCRM metadata (no hardcoded assumption);
   *  - only renames when the old column exists and the new one does not;
   *  - if both exist (e.g. a prior reconcile created an empty `eulogin`),
   *    copies any data across and drops the leftover column;
   *  - does nothing when already migrated.
   *
   * Note: the identically named `funds_vintage_year` column in
   * civicrm_value_srm_financial_information belongs to a different field
   * (Investor "Funds Vintage Year") and is intentionally left untouched.
   */
  public function upgrade_1011(): bool {
    $this->ctx->log->info('Renaming eulogin column from funds_vintage_year to eulogin');

    // Resolve the actual table name for the EIC_Awardee_representative group.
    $table = CRM_Core_DAO::singleValueQuery("
      SELECT cg.table_name
      FROM civicrm_custom_group cg
      WHERE cg.name = 'EIC_Awardee_representative'
    ");

    if (empty($table)) {
      $this->ctx->log->warning('EIC_Awardee_representative custom group not found; skipping eulogin column rename.');
      return TRUE;
    }

    $hasOld = (bool) CRM_Core_DAO::singleValueQuery(
      'SHOW COLUMNS FROM `' . $table . '` LIKE %1',
      [1 => ['funds_vintage_year', 'String']]
    );
    $hasNew = (bool) CRM_Core_DAO::singleValueQuery(
      'SHOW COLUMNS FROM `' . $table . '` LIKE %1',
      [1 => ['eulogin', 'String']]
    );

    if ($hasOld && !$hasNew) {
      // Clean rename, preserving data and column definition (Text 255).
      CRM_Core_DAO::executeQuery(
        'ALTER TABLE `' . $table . '` CHANGE COLUMN `funds_vintage_year` `eulogin` VARCHAR(255) NULL DEFAULT NULL'
      );
      $this->ctx->log->info("Renamed {$table}.funds_vintage_year to eulogin.");
    }
    elseif ($hasOld && $hasNew) {
      // A prior reconcile already created an empty `eulogin`. Preserve any data
      // then drop the leftover column.
      CRM_Core_DAO::executeQuery(
        'UPDATE `' . $table . '` SET `eulogin` = `funds_vintage_year` WHERE `eulogin` IS NULL OR `eulogin` = %1',
        [1 => ['', 'String']]
      );
      CRM_Core_DAO::executeQuery('ALTER TABLE `' . $table . '` DROP COLUMN `funds_vintage_year`');
      $this->ctx->log->info("Merged {$table}.funds_vintage_year into eulogin and dropped the leftover column.");
    }
    else {
      // Already migrated (only `eulogin` exists) or neither column present.
      $this->ctx->log->info("No rename needed for {$table} (eulogin column already correct).");
    }

    return TRUE;
  }

  /**
   * Sync the EIC Awardee representative "eulogin" custom field metadata so its
   * `column_name` matches the physical column renamed in upgrade_1011.
   *
   * upgrade_1011 renamed the DB column from `funds_vintage_year` back to `eulogin` but did
   * not update `civicrm_custom_field.column_name`, which CiviCRM uses to build
   * its SELECTs. a no-op once corrected.
   */
  public function upgrade_1012(): bool {
    $this->ctx->log->info('Syncing eulogin custom field column_name metadata to match renamed column');

    // Some environments may no longer have this group/field. Only proceed when
    // the eulogin custom field still exists with the stale column_name.
    $fieldId = CRM_Core_DAO::singleValueQuery(
      'SELECT cf.id
       FROM civicrm_custom_field cf
       JOIN civicrm_custom_group cg ON cg.id = cf.custom_group_id
       WHERE cg.name = %1 AND cf.name = %2 AND cf.column_name = %3',
      [
        1 => ['EIC_Awardee_representative', 'String'],
        2 => ['eulogin', 'String'],
        3 => ['funds_vintage_year', 'String'],
      ]
    );

    if (empty($fieldId)) {
      $this->ctx->log->info('EIC_Awardee_representative.eulogin field with stale column_name not found; nothing to sync.');
      return TRUE;
    }

    CRM_Core_DAO::executeQuery(
      'UPDATE civicrm_custom_field SET column_name = %1 WHERE id = %2',
      [
        1 => ['eulogin', 'String'],
        2 => [$fieldId, 'Integer'],
      ]
    );
    $this->ctx->log->info("Updated custom field {$fieldId} column_name to eulogin.");

    return TRUE;
  }

  /**
   * Disable unused extensions
   */
  public function upgrade_1013(): bool {
    return $this->disable_extension(['chart_kit', 'civicalendar']);
  }

  /**
   * Enable eic_calculated_fields
   */
  public function upgrade_1014(): bool {
    return $this->enable_extension(['eic_calculated_fields']);
  }

  /**
   * Register the Contact Summary profiles as "Profile" usages (UFJoin).
   *
   * The profiles (UFGroup/UFField) and the contact layouts (ContactLayout) are
   * shipped as managed entities, but the UFJoin row that marks a profile as
   * "used for → Profile" cannot be expressed as a managed entity. Without it
   * the `profile.*` blocks referenced by the ContactLayout definitions have no
   * usage record to bind to, so those panels render empty.
   *
   * This covers environments that upgrade in place. Fresh installs are handled
   * by _eic_config_ensure_profile_ufjoins() from hook_civicrm_postInstall(),
   * because civix sets schema_version to the latest on install and so skips the
   * historical upgrade_NNNN() steps. Both paths share the same idempotent
   * helper, so re-running is a no-op.
   */
  public function upgrade_1015(): bool {
    $this->ctx->log->info('Registering Contact Summary profile usages (UFJoin)');
    _eic_config_ensure_profile_ufjoins();
    return TRUE;
  }

  /**
   * Enable eic_importer
   */
  public function upgrade_1016(): bool {
    return $this->enable_extension(['eic_importer']);
  }  

  /**
   * Enable eic_importer
   */
  public function upgrade_1017(): bool {
    return $this->enable_extension(['usernotification']);
  }  
}
