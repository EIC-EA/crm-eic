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
# Remove form builder forms that were potentially created locally
# (the folder only exists once a form was saved locally, e.g. not on a fresh install)
ANG_DIR=/opt/drupal/web/sites/default/files/civicrm/ang
if [ -d "$ANG_DIR" ]; then
  # drop the previous backup, otherwise mv nests ang/ inside ang.todelete/
  rm -rf "${ANG_DIR}.todelete"
  mv "$ANG_DIR" "${ANG_DIR}.todelete"
else
  echo "No local FormBuilder forms in $ANG_DIR, nothing to move"
fi
# Kill all SQL queries that could be locked. It could potentially block flush or upgrade:db
drush sql:query "show processlist"; for i in $( drush sql:query "show processlist" | grep LOCK | cut -f 1 ); do echo "killing $i"; drush sql:query "kill $i"; done; drush sql:query "show processlist"

cv --verbose php:eval 'var_export((new CRM_NcConfig_Upgrader())->beforeUpgradeAndReconcile());'

cv --verbose --no-interaction flush --exclude entities
cv --verbose --no-interaction upgrade:db
cv --verbose --no-interaction flush

# The following two MUST BE EXECUTED IN EVERY DEPLOYMENT. They import XCM and FormProcessors.
cv --verbose php:eval 'var_export(load_civicrm_settings_callback());'
cv --verbose php:eval 'var_export(load_form_processor_callback());'

# v1.4.0 only - EICSRM-405 - Clean out left over items
cv api4 RelationshipType.delete '{"where": [["id", "IN", [22, 23, 27, 28]]]}'
# v1.4.0 only - EICSRM-398 - Add users to groups
for cid in 45352 45535 46085 46075; do
  for g in "EIC BAS Programme" "EIC VentureMatch" "Investment Associate"; do
    cv api4 GroupContact.save "{\"records\":[{\"contact_id\":$cid,\"group_id:label\":\"$g\",\"status\":\"Added\"}],\"match\":[\"contact_id\",\"group_id\"]}"
  done
done
cv api4 GroupContact.get '{"select":["contact_id","group_id:label","status"],"where":[["contact_id","IN",[45352,45535,46085,46075]],["group_id:label","IN",["EIC BAS Programme","EIC VentureMatch","Investment Associate"]]],"orderBy":{"contact_id":"ASC"}}'
# v1.4.0 only - EICSRM-192 + EICSRM-193 - Import Pre-Accelerator + Ukrainian tech
bash -x /opt/drupal/civicrm-ext/eic_import/import_script.sh 14 19
# v1.4.0 only - EICSRM-300 - Import EU Survey data
cv api4 -U admin EicImporterCSVPath.put filepath=/opt/drupal/private_files/ExportPIC.csv helpers=VM_Fundraising_Assessment_Eu_Survey_Mapping,VM_Fundraising_Assessment_Eu_Survey
# v1.4.0 only - EICSRM-296 - Import Google Sheet data
# cv php:eval 'CRM_NcConfig_GoogleSheetImport::create()->run();'


# Flush the redis cache
drush php:eval 'print_r(\Drupal\redis\ClientFactory::getClient()->info());'
drush php:eval '\Drupal\redis\ClientFactory::getClient()->flushAll();'
drush php:eval 'print_r(\Drupal\redis\ClientFactory::getClient()->info());'

cv --verbose --no-interaction flush

drush state:set system.maintenance_mode 0

drush cache:rebuild

drush status
drush config:status
drush updatedb:status
cv status
