<?php

use Bootgly\WPI\Nodes\HTTP_Server_CLI\Request;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\BodyParser;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\CORS;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\RequestId;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\SecureHeaders;
use Web\API\Problems;


/**
 * Server-side handler shared by every E2E case — reproduces the production
 * middleware stack of DearYou.Project.php over the REAL route set.
 */
return static function (Request $Request, Response $Response, Router $Router): Generator {
   static $routes = null;
   static $Middlewares = null;

   $routes ??= require dirname(__DIR__, 3) . '/router/routes/API.routes.php';
   $Middlewares ??= [
      new SecureHeaders,
      new RequestId,
      new CORS(origins: ['http://localhost:3000'], expose: ['X-Request-Id']),
      new BodyParser(maxSize: 64 * 1024),
      new Problems,
   ];

   $Router->intercept(...$Middlewares);

   yield from $routes($Request, $Response, $Router);
};
