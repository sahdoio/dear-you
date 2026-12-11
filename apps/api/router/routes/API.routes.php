<?php

use Bootgly\API\Security\JWT\Policies;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authenticating;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication\JWT as JWTGuard;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\RateLimit;
use DearYou\Modules\Auth\App\Http\Controllers\Profiles;
use DearYou\Modules\Auth\App\Http\Controllers\Registrations;
use DearYou\Modules\Auth\App\Http\Controllers\Sessions;
use DearYou\Modules\Auth\App\Http\Failures;
use DearYou\Modules\Auth\Domain\Failure;
use DearYou\Modules\Auth\Infra\Security\Keys;
use DearYou\Modules\Shared\App\Http\Controller;
use DearYou\Modules\Shared\Infra\Configs;
use Web\API\Action;


// ! Built once per worker
$issuer = (string) (Configs::read('auth')?->JWT->Issuer->get() ?? 'dear-you');
$Auth = new Authentication(
   new Authenticating(new JWTGuard(Keys::load(), new Policies(issuers: $issuer, subject: true))),
   Fallback: static function (Request $Request, Response $Response): Response {
      return Failures::translate(Failure::Unauthenticated)->render($Response);
   }
);
$LoginLimit = new RateLimit(
   limit: 10,
   window: 60,
   key: static fn (object $Request): string => "login:{$Request->peer}"
);
$RegisterLimit = new RateLimit(
   limit: 20,
   window: 600,
   key: static fn (object $Request): string => "register:{$Request->peer}"
);

return static function (Request $Request, Response $Response, Router $Router) use ($Auth, $LoginLimit, $RegisterLimit): Generator
{
   // * Index
   yield $Router->route('/', function (Request $Request, Response $Response) {
      return $Response->JSON->send([
         'name' => 'Dear You API',
         'version' => 'v1',
      ]);
   }, GET);

   // * Auth (v1)
   yield $Router->route('/v1/auth/register', new Action(Registrations::class, 'create'), POST, middlewares: [$RegisterLimit]);
   yield $Router->route('/v1/auth/login', new Action(Sessions::class, 'create'), POST, middlewares: [$LoginLimit]);
   yield $Router->route('/v1/auth/refresh', new Action(Sessions::class, 'update'), POST);
   yield $Router->route('/v1/auth/logout', new Action(Sessions::class, 'delete'), POST);
   yield $Router->route('/v1/auth/me', new Action(Profiles::class, 'show'), GET, middlewares: [$Auth]);

   // * Fallback
   yield $Router->route('/*', function (Request $Request, Response $Response) {
      return Controller::fail(404, 'not_found', 'Route not found.')->render($Response);
   });
};
