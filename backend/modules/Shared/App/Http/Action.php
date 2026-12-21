<?php

namespace DearYou\Modules\Shared\App\Http;


use function method_exists;
use InvalidArgumentException;

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use DearYou\Modules\Shared\Infra\Container;


/**
 * Invokable controller-action dispatcher with dependency injection.
 *
 * Like `Web\API\Action` (validated at registration, a fresh controller per
 * request), but the container resolves the parameters of the action, and of the
 * controller constructor, by type. The action runs as deferred work, so it can
 * await the database without blocking the worker.
 */
final class Action
{
   // * Config
   /** @var class-string */
   public private(set) string $controller;
   public private(set) string $action;


   /**
    * @param class-string $controller The controller class to build at dispatch time.
    * @param string $action The action (method) to call on the controller.
    *
    * @throws InvalidArgumentException When the action does not exist on the controller.
    */
   public function __construct (string $controller, string $action)
   {
      // ? Fail loud at registration time — never at request time
      if (method_exists($controller, $action) === false) {
         throw new InvalidArgumentException(
            "Action `{$controller}::{$action}` does not exist."
         );
      }

      // * Config
      $this->controller = $controller;
      $this->action = $action;
   }

   /**
    * Dispatch the action from a container opened for this request.
    */
   public function __invoke (Request $request, Response $response): Response
   {
      $callable = [$this->controller, $this->action];

      // : The deferred work gets its own Response and Request — inject those
      return $response->defer(static function (Response $response, Request $request) use ($callable): void {
         Container::open($response->Database, [
            Request::class => $request,
            Response::class => $response,
         ])->call($callable);
      });
   }
}
