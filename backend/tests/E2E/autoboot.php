<?php

namespace DearYou\tests\E2E;


use function define;
use function defined;
use function dirname;
use function getenv;
use function getmypid;
use function is_file;
use function sys_get_temp_dir;
use function unlink;
use RuntimeException;

use Bootgly\ACI\Logs\Data\Display;
use Bootgly\ACI\Tests\Suite;
use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Schema\Runner as Migrations;
use Bootgly\API\Endpoints\Server\Modes;
use Bootgly\API\Environment\Configs as EnvironmentConfigs;
use Bootgly\API\Environment\Configs\DatabaseConfig;
use Bootgly\API\Projects\Configs;
use Bootgly\WPI\Nodes\HTTP_Server_CLI;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Configs as ServerConfigs;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Configs as ResponseConfigs;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Resources\Database as DatabaseResource;
use DearYou\tests\E2E\fixtures\State;


/**
 * Auth API E2E — boots the real route set on a test-mode HTTP server against
 * an isolated PostgreSQL database (`DB_NAME=dearyou_test`), recreated from
 * the migrations on every run.
 */
return new Suite(
   // * Config
   autoBoot: function (null|Suite $Suite = null): true {
      Display::show(Display::NONE);

      $root = dirname(__DIR__, 2); // backend (projects/DearYou)

      // ? Never run against the development/production database
      $name = (string) getenv('DB_NAME');
      if ($name !== 'dearyou_test') {
         throw new RuntimeException("E2E refuses DB_NAME='{$name}': run with DB_NAME=dearyou_test (docker compose run --rm api-test).");
      }

      require_once __DIR__ . '/fixtures/State.php';

      // @ Define BOOTGLY_PROJECT — anchors configs/ for the controllers
      if ( !defined('BOOTGLY_PROJECT') ) {
         $Project = require "{$root}/DearYou.Project.php";
         $Project->Configs = new Configs("{$root}/configs/");
         define('BOOTGLY_PROJECT', $Project);
      }

      // @ Fresh schema + migrations
      $Scope = new EnvironmentConfigs("{$root}/configs/")->get('database');
      if ($Scope === null) {
         throw new RuntimeException('Missing configs/database scope.');
      }
      $Database = new SQL(new DatabaseConfig($Scope)->configure());
      foreach (['DROP SCHEMA IF EXISTS public CASCADE', 'CREATE SCHEMA public'] as $sql) {
         $Operation = $Database->await($Database->query($sql));
         if ($Operation->error !== null) {
            throw new RuntimeException("E2E schema reset failed: {$Operation->error}");
         }
      }
      $lock = sys_get_temp_dir() . '/dearyou-e2e-' . getmypid() . '.migrations.lock';
      new Migrations($Database, "{$root}/database/migrations", $lock)->up();
      State::$Database = $Database;

      HTTP_Server_CLI::pretest($Suite, specs: __DIR__);

      $HTTP_Server_CLI = new HTTP_Server_CLI(Mode: Modes::Test);
      $HTTP_Server_CLI->configure(
         new ServerConfigs(
            host: '0.0.0.0',
            port: 8102,
            workers: 1
         ),
         new ResponseConfigs(
            Resources: ['Database' => DatabaseResource::provide("{$root}/configs/")]
         )
      );

      $started = false;
      try {
         $started = true;
         $HTTP_Server_CLI->start();
         $HTTP_Server_CLI->Commands->command('test');

         return true;
      }
      finally {
         // @ Terminate workers before removing their shared state
         if ($started === true) {
            $HTTP_Server_CLI->Process->stopping = true;
            $HTTP_Server_CLI->Process->Children->terminate();
            $HTTP_Server_CLI->Process->State->clean();
         }
         if (is_file($lock)) {
            unlink($lock);
         }
      }
   },
   suiteName: __NAMESPACE__,
   // * Data
   tests: [
      // Index + registration
      '1.1-index',
      '1.2-register',
      '1.3-register-duplicate',
      '1.4-register-invalid',
      '1.5-register-not-json',
      '1.6-credentials-at-rest',
      // Login + profile
      '2.1-login-wrong-password',
      '2.2-login-unknown-email',
      '2.3-login',
      '2.4-me',
      '2.5-me-without-token',
      '2.6-me-tampered-token',
      '2.7-me-foreign-signature',
      '2.8-me-expired-token',
      // Refresh rotation + reuse detection
      '3.1-refresh',
      '3.2-refresh-grace-retry',
      '3.3-refresh-again',
      '3.4-refresh-reuse-revokes-all',
      '3.5-refresh-after-revocation',
      '3.6-refresh-malformed',
      // Logout
      '4.1-login-new-session',
      '4.2-logout',
      '4.3-refresh-after-logout',
      '4.4-logout-idempotent',
      // HTTP surface
      '5.1-not-found',
      '5.2-cors-preflight',
      '5.3-status',
   ]
);
