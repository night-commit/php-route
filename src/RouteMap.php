<?php

namespace NightCommit\PHP\Route;

use NightCommit\PHP\Route\Attributes\Route;
use NightCommit\PHP\Route\Interfaces\Cache;
use ReflectionClass;
use ReflectionMethod;


class RouteMap
{
    public static string $prefix = "";
    public static array $constraints = [];
    public static array $middlewares = [];
    public static array $afterwares = [];

    /**
     * @param array<int,mixed> $constraints
     */
    private static function convertRoutePathToRegex(
        string $path,
        array $constraints = [],
    ): string {
        foreach ($constraints as $segment => $regex) {
            unset($constraints[$segment]);
            $constraints["/\{$segment\}/"] = "($regex)";
        }

        $constraints["/\{\w+\}/"] = "(\w+)";

        return preg_replace(array_keys($constraints), $constraints, $path);
    }

    /**
     * @param ReflectionClass  $reflectionClass
     * @param Route            $classRouteAttribute
     * @param ReflectionMethod $reflectionMethod
     * @param Route            $methodRouteAttribute
     *
     * @return array
     */
    public static function createRouteSchema(
        ReflectionClass $reflectionClass,
        Route $classRouteAttribute,
        ReflectionMethod $reflectionMethod,
        Route $methodRouteAttribute,
    ): array {
        $path = self::$prefix .
            $classRouteAttribute->path .
            $methodRouteAttribute->path;

        $constraints = array_unique(
            array_merge(
                self::$constraints,
                $classRouteAttribute->constraints,
                $methodRouteAttribute->constraints,
            ),
        );

        return [
            "path" => explode('/', trim(self::convertRoutePathToRegex($path, $constraints), '/')),
            "methods" => [
                $methodRouteAttribute->methods => [
                    "name" => "$classRouteAttribute->name$methodRouteAttribute->name",
                    "action" => [
                        $reflectionClass->getName(),
                        $reflectionMethod->getName(),
                    ],
                    "middlewares" => array_unique(
                        array_merge(
                            self::$middlewares,
                            $classRouteAttribute->middlewares,
                            $methodRouteAttribute->middlewares,
                        ),
                    ),
                    "afterwares" => array_unique(
                        array_merge(
                            self::$afterwares,
                            $classRouteAttribute->afterwares,
                            $methodRouteAttribute->afterwares,
                        ),
                    ),
                ],
            ],
        ];
    }

    /**
     * @param array<int,mixed> $routes
     */
    public static function buildRouteMap(array $routes): array
    {
        $map = [];

        foreach ($routes as $route) {

            $map[$route['path'][0]] ??= [];

            $currentMapLine = &$map[$route['path'][0]];

            unset($route['path'][0]);

            foreach ($route['path'] as $segment) {
                $currentMapLine['next'][$segment] ??= ['next' => []];
                $currentMapLine = &$currentMapLine['next'][$segment];
            }

            $currentMapLine['methods'][key($route['methods'])] = current(
                $route['methods'],
            );

        }

        return $map;
    }

    // private static function buildClassRouteMap()

    /**
     * @param array<int,mixed> $routeMap
     */
    private static function checkUriSegmentInRouteMap(
        string $segment,
        array &$routeMap,
        mixed &$varialbeSegment = null,
    ): ?array {
        foreach ($routeMap as $route => $routeInfo) {
            if (
                preg_match("/$route/", $segment, $matches) &&
                key_exists(1, $matches)
            ) {
                $varialbeSegment = $matches[1];
                return $routeInfo;
            }
        }

        return null;
    }

    /**
     * @param array $routeMap
     * @param array $uriSegments
     * @param null|string[] $matches
     */
    public static function matchRoute(
        array $routeMap,
        array $uriSegments,
        ?array &$matches = [],
    ): ?array {
        if (!key_exists(current($uriSegments), $routeMap)) {
            return null;
        }

        $routeMap = $routeMap[array_shift($uriSegments)];

        foreach ($uriSegments as $segment) {
            if (
                empty(($routeMap = $routeMap["next"])) ||
                \is_null(
                    $routeMap = self::checkUriSegmentInRouteMap(
                        $segment,
                        $routeMap,
                        $variableSegment,
                    ),
                )
            ) {
                return null;
            }

            $variableSegment === null ?: ($matches[] = $variableSegment);
        }

        return $routeMap["methods"] ?? null;
    }
    /**
     * @param array<int,mixed> $routeMethods
     */
    public static function isMethodAllowed(
        string $requestMethod,
        array $routeMethods,
    ): ?array {
        $requestMethod = strtoupper($requestMethod);

        foreach ($routeMethods as $methods => $methodInfo) {
            if (\in_array($requestMethod, explode("|", strtoupper($methods)))) {
                return $methodInfo;
            }
        }

        return null;
    }
}
