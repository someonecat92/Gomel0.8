<?php
require_once 'gomel_validator.php';

$script = file_get_contents('example_levels/level_branch.gomel');
$validator = new GomelValidator();
$res = $validator->validate($script);

if (!$res['ok']) {
    echo "ERRORS:\n";
    foreach ($res['errors'] as $e) echo "- $e\n";
}
if (!empty($res['warnings'])) {
    echo "WARNINGS:\n";
    foreach ($res['warnings'] as $w) echo "- $w\n";
}

echo $res['ok'] ? "Script is VALID.\n" : "Script has errors.\n";
