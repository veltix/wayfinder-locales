<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;
use Veltix\WayfinderLocales\Route\LocaleRouteResolver;
use Veltix\WayfinderLocales\Wayfinder\LocalizedRouteMethod;
use Veltix\WayfinderLocales\Wayfinder\TypeScriptEmitterExtension;

use function Orchestra\Testbench\Pest\defineEnvironment;
use function Orchestra\Testbench\Pest\defineRoutes;

beforeEach(function (): void {
    if (! ResultConverter::getRegistry()->hasConverter(TypeScriptConverter::class)) {
        ResultConverter::register(TypeScriptConverter::class);
    }
});

defineEnvironment(function (Application $app): void {
    $app['config']->set('wayfinder-locales.locales', ['en', 'de']);
    $app['config']->set('wayfinder-locales.default_locale', 'en');
});

defineRoutes(function (Router $router): void {
    $router->get('/{locale?}/unsubscribe', fn () => 'ok')
        ->name('unsubscribe.show')
        ->localized(['en' => 'unsubscribe', 'de' => 'abmelden']);

    $router->post('/{locale?}/unsubscribe', fn () => 'ok')
        ->name('unsubscribe.store')
        ->localized(['en' => 'unsubscribe', 'de' => 'abmelden']);
});

it('emits a localized route that shares its controller method with other routes', function (): void {
    $extension = app(TypeScriptEmitterExtension::class);
    $resolver = app(LocaleRouteResolver::class);

    $routes = array_map(rangerRouteNamed(...), ['unsubscribe.show', 'unsubscribe.store']);

    foreach ($routes as $route) {
        $extension->register($route, $resolver->resolveForRangerRoute($route));
    }

    $method = $extension->makeRouteMethod($routes[0], withForm: false, relatedRoutes: $routes);

    expect($method)->toBeInstanceOf(LocalizedRouteMethod::class)
        ->and($method->controllerMethod())->toContain('method: "get"', 'method: "post"');
});
