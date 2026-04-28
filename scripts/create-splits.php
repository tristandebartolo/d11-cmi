<?php
$splits = ['dev', 'staging', 'preprod', 'prod'];
$weight = 0;
foreach ($splits as $name) {
  $folder = DRUPAL_ROOT . '/../config/' . $name;
  if (!is_dir($folder)) {
    mkdir($folder, 0755, TRUE);
    print 'Folder ' . $folder . ' created' . PHP_EOL;
  }
  else {
    print 'Folder ' . $folder . ' already exists' . PHP_EOL;
  }

  $split = \Drupal\config_split\Entity\ConfigSplitEntity::create([
    'id' => $name,
    'label' => ucfirst($name),
    'folder' => '../config/' . $name,
    'weight' => $weight++,
    'status' => FALSE,
    'storage' => 'folder',
  ]);
  $split->save();
  print 'Split ' . $name . ' created' . PHP_EOL;
}