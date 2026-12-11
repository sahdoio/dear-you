<?php

use Bootgly\API\Security\JWT\Policies;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authenticating;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\Authentication\JWT as JWTGuard;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\RateLimit;
use DearYou\Controllers\Controller;
use DearYou\Controllers\Profiles;
use DearYou\Controllers\Registrations;
use DearYou\Controllers\Sessions;
use Web\API\Action;


// ! Built once per worker
$issuer = (string) (Controller::configure('auth')?->JWT->Issuer->get() ?? 'dear-you');
$Auth = new Authentication(
   new Authenticating(new JWTGuard(Controller::authorize(), new Policies(issuers: $issuer, subject: true))),
   Fallback: static function (Request $Request, Response $Response): Response {
      return Controller::fail(401, 'unauthenticated', 'A valid access token is required.')->render($Response);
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
