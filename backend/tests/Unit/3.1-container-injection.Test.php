<?php

use function basename;
use function dirname;
use function glob;

use Bootgly\ACI\Tests\Suite\Test;
use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use DearYou\Modules\Auth\App\UseCases\CreateAccount;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Shared\Infra\Container;
use DearYou\Modules\Shared\Infra\Database;
use DearYou\tests\Unit\fixtures\ProbesController;
use DearYou\tests\Unit\fixtures\Tokens;


return new Test(
   description: 'Container injects every use case by type and never opens a connection of its own',
   test: function () {
      // @ A connection stand-in — nothing here runs SQL
      $SQL = new ReflectionClass(SQL::class)->newInstanceWithoutConstructor();
      // ! The real token adapter reads the booted project config; E2E covers it
      $Entry = new stdClass;
      $entries = [TokensPort::class => new Tokens, stdClass::class => $Entry];
      $Container = Container::open($SQL, $entries);

      // @ Every use case of every module (catches a missing binding at test time)
      $files = glob(dirname(__DIR__, 2) . '/modules/*/App/UseCases/*.php') ?: [];
      yield assert(
         assertion: $files !== [],
         description: 'use cases discovered under modules/*/App/UseCases'
      );
      foreach ($files as $file) {
         $module = basename(dirname($file, 3));
         $useCase = "DearYou\\Modules\\{$module}\\App\\UseCases\\" . basename($file, '.php');
         yield assert(
            assertion: $Container->get($useCase) instanceof $useCase,
            description: "{$useCase} resolves"
         );
      }

      yield assert(
         assertion: $Container->get(AccountsPort::class) instanceof Accounts,
         description: 'a port resolves to its Infra adapter'
      );

      // @ Action parameters
      $first = $Container->call([ProbesController::class, 'show']);
      yield assert(
         assertion: $first['CreateAccount'] instanceof CreateAccount && $first['Entry'] === $Entry,
         description: 'action parameters are resolved by type'
      );
      $second = Container::open($SQL, $entries)->call([ProbesController::class, 'show']);
      yield assert(
         assertion: $first['controller'] !== $second['controller'] && $first['Database'] !== $second['Database'],
         description: 'requests share neither the controller nor the database context'
      );

      // @ Guards
      foreach ([SQL::class, Transaction::class] as $raw) {
         try {
            $Container->get($raw);
            $refused = false;
         }
         catch (LogicException) {
            $refused = true;
         }
         yield assert(
            assertion: $refused,
            description: "{$raw} is never autowired"
         );
      }
      try {
         $Container->get(Database::class)->Transaction;
         $refused = false;
      }
      catch (LogicException) {
         $refused = true;
      }
      yield assert(
         assertion: $refused,
         description: 'adapters fail loudly outside a transaction'
      );
   }
);
