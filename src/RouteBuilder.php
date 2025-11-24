<?php

namespace NightCommit\PHP\Route;

use Closure;
use FilesystemIterator;
use NightCommit\PHP\Route\Attributes\Route;
use NightCommit\PHP\Route\Interfaces\Cache;
use RecursiveDirectoryIterator;

class RouteBuilder
{
    /**
     * @var string
     */
    public static string $controllersPath;

    /**
     * @var bool
     */
    public static bool $cacheMode = false;

    /**
    * @var null|Cache
    */
    public static ?Cache $cache = null;

    /**
     * @param array<int,mixed> $constraints
     */
    public static function setConstraints(array $constraints): void
    {
        RouteMap::$constraints = $constraints;
    }
    /**
     * @param array<int,mixed> $middlewares
     */
    public static function middlewares(string ...$middlewares): void
    {
        RouteMap::$middlewares = $middlewares;
    }
    /**
     * @param array<int,mixed> $afterwares
     */
    public static function afterwares(string ...$afterwares): void
    {
        RouteMap::$afterwares = $afterwares;
    }

    /**
     * @param Closure(): void $callback
     */
    public static function notFound(Closure $callback): void
    {
        RequestHandler::$notFoundCallback = $callback;
    }

    /**
     * @param Closure(): void $callback
     */
    public static function methodNotAllowed(Closure $callback): void
    {
        RequestHandler::$methodNotAllowedCallback = $callback;
    }

    /**
     * @param string $class
     *
     * @return array
     */
    private static function getClassRoutes(string $class): array
    {
        $attributes = ($reflectionClass = new \ReflectionClass(
            $class,
        ))->getAttributes(Route::class);

        $classRouteAttribute = \count($attributes)
            ? $attributes[0]->newInstance()
            : new Route();

        $classRoutes = [];

        foreach ($reflectionClass->getMethods() as $reflectionMethod) {
            $methodRouteAttribute = $reflectionMethod->getAttributes(
                Route::class,
            );

            if (!\count($methodRouteAttribute)) {
                continue;
            }

            $methodRouteAttribute = $methodRouteAttribute[0]->newInstance();

            $classRoutes[] = RouteMap::createRouteSchema(
                $reflectionClass,
                $classRouteAttribute,
                $reflectionMethod,
                $methodRouteAttribute,
            );
        }

        return $classRoutes;
    }

    public static function hadnleRequest(): void
    {

        ///**
        //* @var null|array<string,string[]>
        //*/
        //$maps = self::$cache->get('route_cache');

        //if (self::$cache !== null && $maps !== null)
        //{
        //    RequestHandler::handle($maps['route_map']);
        //    return;
        //}

        //$dir = new RecursiveDirectoryIterator(
        //    self::$controllersPath,
        //    FilesystemIterator::SKIP_DOTS
        //);

        //$iter = new RecursiveDirectoryIterator($dir);

        ///** @var \SplFileInfo */
        //foreach($iter as $file)
        //{
        //    $classMapInfo = $maps['class_map'][$file->getFilename()] ?? null;

        //    if (!is_null($classMapInfo))
        //    {
        //        if ($file->getMTime() > $classMapInfo['mt'])
        //        {
        //            // foreach($)
        //        }
        //        // foreach (FileInspector::getClasses(self::$controllersPath) as $class) {
        //            // if(!empty( $routesPerClass = self::getClassRoutes($class) )) {
        //                // $classRoutes = array_merge($routes, $routesPerClass);
        //            // }

        //    }
        //}
        $routes = [];

        foreach (FileInspector::getClasses(self::$controllersPath) as $class) {
            if(!empty( $routesPerClass = self::getClassRoutes($class) )) {
                $routes = array_merge($routes, $routesPerClass);
            }
        }

        //foreach($routes as $route) {
        //    $classMap[ $route['methods'][key($route['methods'])]['action'][0] ] []
        //    = array_merge($route['path'], ['methods', key($route['methods'])]);
        //}

        RequestHandler::handle(RouteMap::buildRouteMap($routes));
    }
}
