<?php

namespace Deployer;

require_once 'recipe/craftcms.php';
require_once __DIR__ . '/common.php';

// Shared files that need to persist between deployments
set('shared_files', [
    '.env'
]);

// Shared directories that need to persist between deployments
set('shared_dirs', [
    'storage',
    'web/assets',
    'migrations',
]);

// Writable directories
set('writable_dirs', [
    'config/project',
    'storage',
    'storage/backups',
    'storage/logs',
    'web/assets',
    'web/cpresources',
]);

// Custom Craft Tasks
desc('Output warning after deployment failure');
task('craft:fail-warning', function () {
    warning('The Craft deployment failed, please review DB backups (storage/backups) to assess whether you need to restore the database.');
});

// @deprecated Not sure if this is still required
desc('Craft storage: reset storage permissions');
task('craft:storage', function () {
    writeln('Updating storage directory permissions');
    invoke('deploy:writable');
});

desc('Runs pending Craft CMS migrations and applies pending project config changes');
task('craft:up', [
    craft('up --interactive=0')(),
    craft('cache/flush-schema db')()
])->once();

// Clear Craft's file cache (incl. the DB schema cache) and reload PHP-FPM.
// Usage: dep craft:clear-runtime-cache production
desc('Deletes storage/runtime/cache and reloads PHP-FPM');
task('craft:clear-runtime-cache', function () {
    $cacheDir = '{{deploy_path}}/shared/storage/runtime/cache';

    // Guard against an empty/unexpected path before running rm -rf
    if (!test("[ -d $cacheDir ]")) {
        warning("Cache directory not found: $cacheDir");
        return;
    }

    writeln('Current cache ownership:');
    writeln(run("ls -la $cacheDir | head"));

    // Files are created by the web user, so delete as that user
    run("sudo -u {{http_user}} find $cacheDir -mindepth 1 -delete");
    writeln('<info>Runtime cache cleared</info>');
});

// Deployment tasks
desc('Deploys your project');
task('deploy', [
    'deploy:prepare',
    'deploy:vendors',
    'craft:up',
    'deploy:publish',
    // Clear caches after deployment to ensure that any changes to templates, assets, or config are reflected immediately
    'craft:clear-caches/all', 
]);

after('deploy:failed', 'craft:fail-warning');
