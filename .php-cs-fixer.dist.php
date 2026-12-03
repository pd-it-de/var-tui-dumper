<?php

// Adapted from symfony/symfony's .php-cs-fixer.dist.php.

return new PhpCsFixer\Config()
    ->setParallelConfig(PhpCsFixer\Runner\Parallel\ParallelConfigFactory::detect())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PHP8x4Migration' => true,
        '@PHP8x4Migration:risky' => true,
        '@PHPUnit11x0Migration:risky' => true,
        '@Symfony' => true,
        '@Symfony:risky' => true,
        'php_unit_attributes' => true,
    ])
    ->setFinder(
        new PhpCsFixer\Finder()
            ->in([__DIR__.'/src', __DIR__.'/tests'])
            ->exclude('var')
            ->append([__FILE__])
    )
;
