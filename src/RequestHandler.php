<?php

namespace NightCommit\PHP\Route;

use Closure;
use NightCommit\PHP\Route\Interfaces\Actions\Action;
use NightCommit\PHP\Route\Interfaces\Actions\Afterware;
use NightCommit\PHP\Route\Interfaces\Actions\Middleware;
use NightCommit\PHP\Route\Interfaces\DI;

class RequestHandler
{
    public static DI $di;

    public static Closure $notFoundCallback;
    public static Closure $methodNotAllowedCallback;

    public static string $url;
    public static string $requestMethod;

    /**
     * @var Middleware[]
     */
    public static array $middlewares = [];

    /**
     * @var Afterware[]
     */
    public static array $afterwares = [];

    /**
     * @param array<int,mixed> $routeMap
     */
    public static function handle(array $routeMap): void
    {
        /**
        * - link controller with its route paths
        * - if controller is modified remove the controllers paths
        * - if controller is not delted reread its paths and add them to the route map
        */

        $routeSemgents = [];

        $route = RouteMap::matchRoute(
            $routeMap,
            explode("/", trim($_SERVER['REQUEST_URI'], "/")),
            $routeSemgents,
        );

        if ($route === null) {
            self::notFound();
            return;
        }

        $methodInfo = RouteMap::isMethodAllowed($_SERVER['REQUEST_METHOD'], $route);

        if ($methodInfo === null) {
            self::methodNotAllowed();
            return;
        }

        $didActionsComplete = self::triggerActions(
            array_merge(self::$middlewares, $methodInfo["middlewares"]),
        );

        if ($didActionsComplete) {
            self::triggerRouteAction($methodInfo["action"], $routeSemgents);
        }

        self::triggerActions(
            array_merge(self::$afterwares, $methodInfo["afterwares"]),
        );
    }

    private static function notFound(): void
    {
        self::$notFoundCallback ??= function () {
            http_response_code(404);
            echo "Not Found!";
        };

        \call_user_func(self::$notFoundCallback);
    }

    private static function methodNotAllowed(): void
    {
        self::$methodNotAllowedCallback ??= function () {
            http_response_code(405);
            echo "Method Not Allowed!";
        };

        \call_user_func(self::$methodNotAllowedCallback);
    }
    /**
     * @param array<int,mixed> $action
     * @param array<int,mixed> $routeSegments
     */
    private static function triggerRouteAction(
        array $action,
        array $routeSegments,
    ): void {
        $reflectionMethod = new \ReflectionMethod($action[0], $action[1]);

        foreach (
            \array_slice(
                $reflectionMethod->getParameters(),
                \count($routeSegments),
            )
            as $nonScalarParamter
        ) {
            if (self::$di->has($nonScalarParamter->getType())) {
                $routeSegments[] = self::$di->get(
                    $nonScalarParamter->getType(),
                );
            }
        }

        $reflectionMethod->invokeArgs(new ($action[0])(), $routeSegments);
    }

    /**
     * @param string[] $actions
     */
    public static function triggerActions(array $actions): bool
    {
        if (empty(($head = array_shift($actions)))) {
            return true;
        }

        /**
         * @var Action
         */
        $current = $head = self::$di->get($head) ?? new $head();

        foreach ($actions as $action) {
            $current = $current->setNext(
                self::$di->get($action) ?? new $action(),
            );
        }

        return $head->handle() === null;
    }
}
