# crm-common
Common code for the CRM
## first time install
### drop the db (just in case)
drush sql:drop
### initial drupal site install
```
drush site-install --site-name=srm --account-name=admin --account-pass=admin -y
```
### Civicrm install
next install civicrm aswell
```
php -d memory_limit=2G -f /opt/drupal/vendor/bin/cv -- core:install --url=$CIVICRM_UF_BASEURL --db="mysql://$DRUPAL_DATABASE_USERNAME:$DRUPAL_DATABASE_PASSWORD@$DRUPAL_DATABASE_HOST:$DRUPAL_DATABASE_PORT/$DRUPAL_DATABASE_NAME" -K
```
Using the '-K' option , meanin 'keep',  instead of  '-f' (force). Using -f would delete it
and write a generic  one.  And it fails  because `drush site-install` makes `sites/default` read-only  
###
Exit the container
Restart the containers
```
docker compose down
docker compose up -d
```
then run if you do not have a db dump :
```
cv ext:enable eic_config
```
### Fix the theme
In Drupal Admin > Appearance, CiviCRM > CiviCRM Administration theme > Claro 