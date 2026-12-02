drush status
drush config:status
drush updatedb:status
cv status

drush state:set system.maintenance_mode 1
drush --verbose --debug --yes deploy

# The following block executes functions before DB upgrade and reconcile.

# Clean out any relationship that was created using the civicase module
# We choose to only use entities that are independent from civicase
drush sql-query "DELETE FROM civicrm_managed WHERE module='civicrm' AND name LIKE 'civicase:rel:%';"
# Same for activities
#drush sql-query "DELETE FROM civicrm_managed WHERE module='civicrm' AND name LIKE 'civicase:act:%';"

cv --verbose php:eval 'var_export((new CRM_NcConfig_Upgrader())->beforeUpgradeAndReconcile());'

cv --verbose --no-interaction flush --exclude entities
cv --verbose --no-interaction upgrade:db
cv --verbose --no-interaction flush

# The following two MUST BE EXECUTED IN EVERY DEPLOYMENT. They import XCM and FormProcessors.
cv --verbose php:eval 'var_export(load_civicrm_settings_callback());'
cv --verbose php:eval 'var_export(load_form_processor_callback());'

# v1.4.0 only - Clean out left over items
cv api4 RelationshipType.delete '{"where": [["id", "IN", [22, 23, 27, 28]]]}'

cv --verbose --no-interaction flush

drush state:set system.maintenance_mode 0

drush status
drush config:status
drush updatedb:status
cv status
