<?php

namespace DearYou\Modules\Shared\Infra;


use function array_merge;
use LogicException;

use function DI\factory;
use Bootgly\ADI\Databases\SQL\Transaction;
use DearYou\Modules\Auth\Infra\Definitions as AuthDefinitions;
use DI\Container as DIContainer;


/**
 * Project composition root (PHP-DI).
 *
 * - `root()`: one container per worker, for transaction-free services
 *   (controllers, presenters, the unit of work). Built lazily, then reused.
 * - `scope()`: one short-lived container per transaction, where adapters are
 *   bound to that transaction. Requests interleave in a worker (`defer`), so
 *   the transaction is never kept in shared state.
 */
final class Container
{
   /**
    * Definition providers of every module (port → adapter bindings).
    *
    * @var array<int,class-string<Definitions>>
    */
   private const array MODULES = [
      AuthDefinitions::class,
   ];

   // * Metadata
   private static null|DIContainer $Root = null;
   /** @var null|array<string,mixed> */
   private static null|array $definitions = null;


   /**
    * The per-worker container.
    */
   public static function root (): DIContainer
   {
      // :
      return self::$Root ??= new DIContainer(array_merge(self::define(), [
         // ! Never autowire a transaction (it would open a connection of its own):
         //   transaction-bound services resolve only inside `Work::run()`
         Transaction::class => factory(static function (): never {
            throw new LogicException('A Transaction is only available in a scope — run the use case through Work::run().');
         }),
      ]));
   }

   /**
    * A container whose adapters are bound to the given transaction.
    */
   public static function scope (Transaction $transaction): DIContainer
   {
      // :
      return new DIContainer(array_merge(self::define(), [
         Transaction::class => $transaction,
      ]));
   }

   /**
    * Merge the definitions of every module (once per worker).
    *
    * @return array<string,mixed>
    */
   private static function define (): array
   {
      // ?:
      if (self::$definitions !== null) {
         return self::$definitions;
      }

      $definitions = [];
      foreach (self::MODULES as $Module) {
         $definitions = array_merge($definitions, $Module::define());
      }

      // :
      return self::$definitions = $definitions;
   }
}
