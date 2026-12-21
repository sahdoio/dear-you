<?php

use function basename;
use function glob;
use function spl_object_id;

use Bootgly\ACI\Tests\Suite\Test;
use Bootgly\ADI\Databases\SQL\Transaction;
use DearYou\Modules\Auth\Domain\Ports\Accounts as AccountsPort;
use DearYou\Modules\Auth\Domain\Ports\Tokens as TokensPort;
use DearYou\Modules\Auth\Infra\Persistence\Accounts;
use DearYou\Modules\Auth\Infra\Security\Tokens;
use DearYou\Modules\Shared\Infra\Container;
use DearYou\tests\Unit\fixtures\Tokens as FakeTokens;


return new Test(
   description: 'Container resolves every use case from a transaction scope, never from the root',
   test: function () {
      // @ A transaction stand-in — the scope only binds it, no SQL runs here
      $Reflection = new ReflectionClass(Transaction::class);
      $first = $Reflection->newInstanceWithoutConstructor();
      $second = $Reflection->newInstanceWithoutConstructor();
      $read = static fn (object $adapter): mixed => (fn () => $this->Database)->call($adapter);

      // @ Every use case of every module (catches a missing binding at test time)
      $useCases = [];
      foreach (glob(dirname(__DIR__, 2) . '/modules/*/App/UseCases/*.php') ?: [] as $file) {
         $module = basename(dirname($file, 3));
         $useCases[] = "DearYou\\Modules\\{$module}\\App\\UseCases\\" . basename($file, '.php');
      }
      yield assert(
         assertion: $useCases !== [],
         description: 'use cases discovered under modules/*/App/UseCases'
      );

      $Scope = Container::scope($first);
      // ! The real `Tokens::load()` reads the project config (JWT secret), which
      //   only exists in a booted project — E2E covers it; here the Infra entry
      //   is swapped, so the port → adapter alias is still exercised
      $Tokens = new FakeTokens;
      $Scope->set(Tokens::class, $Tokens);
      foreach ($useCases as $useCase) {
         yield assert(
            assertion: $Scope->get($useCase) instanceof $useCase,
            description: "{$useCase} resolves from the scope"
         );
      }

      yield assert(
         assertion: $Scope->get(AccountsPort::class) instanceof Accounts
            && $Scope->get(TokensPort::class) === $Tokens,
         description: 'ports are bound to the Infra adapters'
      );
      yield assert(
         assertion: $read($Scope->get(AccountsPort::class)) === $first,
         description: 'adapters are bound to the scoped transaction'
      );

      $Other = Container::scope($second);
      yield assert(
         assertion: $read($Other->get(AccountsPort::class)) === $second
            && spl_object_id($Other->get(AccountsPort::class)) !== spl_object_id($Scope->get(AccountsPort::class)),
         description: 'each scope builds its own adapters (no transaction leaks between requests)'
      );

      try {
         Container::root()->get(AccountsPort::class);
         $leaked = true;
      }
      catch (LogicException) {
         $leaked = false;
      }
      yield assert(
         assertion: $leaked === false,
         description: 'the root container cannot build transaction-bound adapters'
      );
   }
);
