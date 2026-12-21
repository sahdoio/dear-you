<?php

namespace DearYou\Modules\Shared\Infra;


use LogicException;

use function DI\factory;
use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Resources\Database as Resource;
use DearYou\Modules\Auth\Infra\Definitions as AuthDefinitions;
use DearYou\Modules\Status\Infra\Definitions as StatusDefinitions;
use DI\Container as DIContainer;


/**
 * Project composition root (PHP-DI): opens one container per request or CLI run.
 *
 * Requests interleave in a worker, so instances are never shared between them.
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
      StatusDefinitions::class,
   ];


   /**
    * Open a container bound to the given database.
    *
    * @param array<string,mixed> $entries Extra entries (e.g. the current Request and Response).
    */
   public static function open (SQL|Resource $source, array $entries = []): DIContainer
   {
      // ! Never autowire these: PHP-DI would build a second, unconfigured connection
      $refuse = factory(static function (): never {
         throw new LogicException('Ask for ' . Database::class . ' instead of a raw connection or transaction.');
      });

      $definitions = [
         SQL::class => $refuse,
         Transaction::class => $refuse,
      ];
      foreach (self::MODULES as $Module) {
         $definitions = [...$definitions, ...$Module::define()];
      }

      // :
      return new DIContainer([
         ...$definitions,
         Database::class => new Database($source),
         ...$entries,
      ]);
   }
}
