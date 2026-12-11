<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

/**
 * The bundle's declared dependencies, checked against the bundle installed on its own. Three exceptions:
 *
 * - `symfony/rate-limiter`, `doctrine/dbal`, `doctrine/orm` and `symfony/lock`, which the production code uses but
 *   only requires in development and suggests: the rate limit is wired only when the application names a limiter,
 *   the table of used tokens only when it names a connection, and the lock only when it names a lock factory;
 * - `phil/rate-limit-bundle`, an optional integration: the form extension reports to its channel of abuse only when the
 *   bundle defines the reporter, so it is required in development and suggested;
 * - the `service()` function of the container configurator, which the analyser does not see as declared by
 *   `symfony/dependency-injection` although that package defines it.
 */
return new Configuration()
    ->addPathToScan(__DIR__.'/src', isDev: false)
    ->addPathToScan(__DIR__.'/tests', isDev: true)
    ->ignoreErrorsOnPackages(['symfony/rate-limiter', 'doctrine/dbal', 'doctrine/orm', 'symfony/lock', 'phil/rate-limit-bundle'], [ErrorType::DEV_DEPENDENCY_IN_PROD])
    ->ignoreUnknownFunctions([
        'Symfony\Component\DependencyInjection\Loader\Configurator\service',
    ]);
