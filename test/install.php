<?php

// php install.php <folder of Omeka S>: installs Omeka S with the module, people and items for the browser test.
use Omeka\Installation\Installer;

ob_start();
$root = realpath($argv[1]);
chdir($root);
require $root . '/bootstrap.php';
$_SERVER += ['REQUEST_METHOD' => 'GET', 'HTTP_HOST' => 'localhost', 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => '/', 'SCRIPT_NAME' => '/index.php'];

$config = require $root . '/application/config/application.config.php';
$start = static function () use ($config) {
    $application = Omeka\Mvc\Application::init($config);
    return $application->getServiceManager();
};

$services = $start();
if (!$services->get('Omeka\Status')->isInstalled()) {
    $installer = $services->get('Omeka\Installer');
    $installer->registerVars('Omeka\Installation\Task\CreateFirstUserTask', ['name' => 'Ada', 'email' => 'admin@example.org', 'password-confirm' => ['password' => 'Test-password-1']]);
    $installer->registerVars('Omeka\Installation\Task\AddDefaultSettingsTask', [
        'administrator_email' => 'admin@example.org', 'installation_title' => 'Example Museum', 'time_zone' => 'UTC', 'locale' => '',
    ]);
    if (!$installer->install()) {
        fwrite(STDERR, print_r($installer->getErrors(), true));
        exit(1);
    }
    $services = $start();
}

$entities = $services->get('Omeka\EntityManager');
$admin = $entities->getRepository('Omeka\Entity\User')->findOneBy(['email' => 'admin@example.org']);
$services->get('Omeka\AuthenticationService')->getStorage()->write($admin);
$api = $services->get('Omeka\ApiManager');
foreach (['editor' => 'editor', 'reader' => 'researcher', 'author' => 'author'] as $name => $role) {
    $user = $api->create('users', ['o:name' => ucfirst($name), 'o:email' => $name . '@example.org', 'o:role' => $role, 'o:is_active' => true])->getContent();
    $entity = $entities->find('Omeka\Entity\User', $user->id());
    $entity->setPassword('Test-password-1');
}
$entities->flush();

$values = ['dcterms:title' => ['The first heat pump', true], 'dcterms:creator' => ['Peter von Rittinger', true], 'dcterms:date' => ['1856', true], 'dcterms:identifier' => ['Shelf 12, secret', false]];
$item = ['o:is_public' => true];
foreach ($values as $term => [$text, $public]) {
    $item[$term] = [['type' => 'literal', 'property_id' => $api->search('properties', ['term' => $term])->getContent()[0]->id(), '@value' => $text, 'is_public' => $public]];
}
echo 'item ' . $api->create('items', $item)->getContent()->id() . "\n";
