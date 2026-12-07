<?php

namespace Deployer;

require_once 'vendor/garak/sf-dep/recipe/sf-dep.php';

set('application', 'customize');
set('repository', 'git@ssh.bitbucket.org:garak/{{application}}.git');
set('composer_options', '--no-progress --no-interaction --no-dev --classmap-authoritative --optimize-autoloader --apcu-autoloader');
set('warmup_url', 'https://customize.it/');

host('production')
    ->setHostname('customize')
    ->set('deploy_path', '~/{{application}}')
    ->set('remote_user', 'customize')
    ->set('user', 'customize')
    ->set('cachetool', '/run/php/php8.5-fpm.sock')
;
