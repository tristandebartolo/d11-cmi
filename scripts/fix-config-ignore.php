<?php
$config = \Drupal::configFactory()->getEditable('config_ignore.settings');
$config->set('ignored_config_entities', [
  'system.site',
  'system.mail',
  'webform.webform.*',
]);
$config->save();
print "config_ignore.settings restored\n";