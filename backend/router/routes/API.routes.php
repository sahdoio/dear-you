<?php

use Bootgly\API\Security\JWT\Policies;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authenticating;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication\JWT as JWTGuard;
use DearYou\Modules\Auth\App\Http\Controllers\ProfilesController;
use DearYou\Modules\Auth\App\Http\Controllers\RegistrationsController;
use DearYou\Modules\Auth\App\Http\Controllers\SessionsController;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\App\Http\RateLimits;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Security\Keys;
use DearYou\Modules\Shared\App\Http\Action;
use DearYou\Modules\Shared\App\Http\Controller;
use DearYou\Modules\Shared\Infra\Configs;
use DearYou\Modules\Status\App\Http\Controllers\StatusController;


// ! Built once per worker
$issuer = (string) (Configs::read('auth')?->JWT->Issuer->get() ?? 'dear-you');
$Auth = new Authentication(
   new Authenticating(new JWTGuard(Keys::load(), new Policies(issuers: $issuer, subject: true))),
   Fallback: static function (Request $Request, Response $Response): Response {
      return Failures::translate(Failure::Unauthenticated)->render($Response);
   }
);
$LoginLimit = RateLimits::login();
$RegisterLimit = RateLimits::register();

return static function (Request $Request, Response $Response, Router $Router) use ($Auth, $LoginLimit, $RegisterLimit): Generator
{
   // * Index
   yield $Router->route('/', function (Request $Request, Response $Response) {
      return $Response->JSON->send([
         'name' => 'Dear You API',
         'version' => 'v1',
      ]);
   }, GET);

   // * Status (v1)
   yield $Router->route('/v1/status', new Action(StatusController::class, 'show'), GET);

   // * Auth (v1)
   yield $Router->route('/v1/auth/register', new Action(RegistrationsController::class, 'create'), POST, middlewares: [$RegisterLimit]);
   yield $Router->route('/v1/auth/login', new Action(SessionsController::class, 'create'), POST, middlewares: [$LoginLimit]);
   yield $Router->route('/v1/auth/refresh', new Action(SessionsController::class, 'update'), POST);
   yield $Router->route('/v1/auth/logout', new Action(SessionsController::class, 'delete'), POST);
   yield $Router->route('/v1/auth/me', new Action(ProfilesController::class, 'show'), GET, middlewares: [$Auth]);

   // * Fallback
   yield $Router->route('/*', function (Request $Request, Response $Response) {
      return Controller::fail(404, 'not_found', 'Route not found.')->render($Response);
   });
};
