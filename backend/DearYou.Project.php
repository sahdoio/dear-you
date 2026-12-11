<?php

use Bootgly\API\Endpoints\Server\Modes;
use Bootgly\API\Projects\Project;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\BodyParser;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\CORS;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\RequestId;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\SecureHeaders;
use DearYou\Modules\Auth\Infra\Security\Keys;
use DearYou\Modules\Shared\Infra\Configs as ProjectConfigs;
use Web\API\Problems;
use Web\App;
use Web\App\Configs;


return new Project(
   // # Project Metadata
   name: 'DearYou',
   description: 'Dear You — agentic diary JSON API',
   version: '0.1.0',
   author: 'Dear You',
   exportable: true,

   // # Project Boot Function
   boot: function (array $arguments = [], array $options = []): void
   {
      // ! Fail fast on a missing/weak JWT secret — before any worker forks
      Keys::load();

      $origin = (string) (ProjectConfigs::read('app')?->Web->get() ?? 'http://localhost:3000');

      // @ App shell — JSON API stack (no CSRF: bearer tokens, no cookies);
      //   the Database resource is auto-provided from configs/database/
      $App = new App(Mode: match (true) {
         isSet($options['f']) => Modes::Foreground,
         isSet($options['i']) => Modes::Interactive,
         isSet($options['m']) => Modes::Monitor,
         default => Modes::Daemon
      });

      $App
         ->configure(new Configs(
            port: getenv('PORT') ? (int) getenv('PORT') : 8080,
            workers: 2,
            // ! Workers demote to the kit image's unprivileged account
            user: 'bootgly',
            group: 'bootgly',
            health: '/health',
            Middlewares: [
               new SecureHeaders,
               new RequestId,
               new CORS(origins: [$origin], expose: ['X-Request-Id']),
               new BodyParser(maxSize: 64 * 1024),
               new Problems,
            ]
         ))
         ->load(__DIR__ . '/router')
         ->start();
   }
);
