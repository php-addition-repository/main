<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->files()
    ->name('*.php')
    ->in(__DIR__)
    ->ignoreDotFiles(false)
    ->ignoreVCS(true)
    ->exclude(['.git', '.junie', 'build', 'coverage', 'var/cache', 'vendor', 'website/node_modules'])
    ->append([__DIR__ . '/bin/pending-releases', __DIR__ . '/bin/prepare-release']);

return (new Config())
    ->setRules([
        '@PSR12' => true,
    ])
    ->setFinder($finder);
