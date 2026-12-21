<?php

namespace DearYou\Modules\Shared\Infra;


use Closure;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Resources\Database;


/**
 * Unit of work: one transaction per use case run.
 *
 * Resolves the use case from a container scoped to the open transaction, so
 * every adapter it receives shares that transaction. Whatever the closure
 * returns (a domain value or a `Failure` case) is returned after commit — a
 * business failure never rolls back the side effects that came before it.
 */
final class Work
{
   /**
    * Run a use case inside a transaction.
    *
    * @template TUseCase of object
    * @template TResult
    * @param class-string<TUseCase> $useCase
    * @param Closure(TUseCase): TResult $work
    * @return TResult
    */
   public function run (SQL|Database $database, string $useCase, Closure $work): mixed
   {
      // :
      return $database->transact(
         static fn (Transaction $transaction): mixed => $work(Container::scope($transaction)->get($useCase))
      );
   }
}
