<?php
if (!function_exists('isConnect') || !isConnect('admin')) {
	http_response_code(403);
	exit;
}

$manifest = file_get_contents(__DIR__ . '/info.json');
$metadata = $manifest === false ? null : json_decode($manifest, true);
$version = $metadata['pluginVersion'] ?? null;
if (!is_string($version) || trim($version) === '') {
	echo '<div class="alert alert-danger">{{Impossible de lire la version du plugin VMC dans info.json.}}</div>';
	return;
}

$update = update::byTypeAndLogicalId('plugin', 'vmcAuto');
if (is_object($update) && $update->getConfiguration('version', 'stable') === 'beta') {
	$version .= ' (beta)';
}
?>
<div>
	<strong>{{Version du plugin :}}</strong>
	<span class="label label-primary"><?= htmlspecialchars($version, ENT_QUOTES, 'UTF-8') ?></span>
</div>
