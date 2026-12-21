<?php

namespace DearYou\Modules\Shared\App\Http;


use function method_exists;
use InvalidArgumentException;

use DearYou\Modules\Shared\Infra\Container;


/**
 * Invokable controller-action dispatcher with dependency injection.
 *
 * Same contract as `Web\API\Action` (lazy, validated at registration, a fresh
 * controller per request), but the controller is built by the project
 * container, so its constructor dependencies are autowired.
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
    * Dispatch the action — fresh controller instance per request (`make`, not `get`).
    */
   public function __invoke (object $request, object $response): mixed
   {
      $controller = Container::root()->make($this->controller);

      // :
      return $controller->{$this->action}($request, $response);
   }
}
