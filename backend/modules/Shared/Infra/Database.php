<?php

namespace DearYou\Modules\Shared\Infra;


use Closure;
use LogicException;

use Bootgly\ADI\Databases\SQL;
use Bootgly\ADI\Databases\SQL\Transaction;
use Bootgly\WPI\Nodes\HTTP_Server_CLI\Response\Resources\Database as Resource;


/**
 * Database of one request (or one CLI run), shared by everything its container builds.
 *
 * Whoever runs a use case opens the transaction with `transact()`; adapters read
 * the open one from `$Transaction`. One instance per container: requests
 * interleave in a worker, so it must never be kept across them.
 */
final class Database
{
   // * Config
   private SQL|Resource $Source;

   // * Data
   private null|Transaction $Current = null;

   // * Metadata
   /** The open transaction. */
   public Transaction $Transaction {
      get => $this->Current
         ?? throw new LogicException('No open transaction — run the use case inside Database::transact().');
   }


   public function __construct (SQL|Resource $Source)
   {
      // * Config
      $this->Source = $Source;
   }

   /**
    * Run work inside one transaction: commit when it returns, roll back when it throws.
    *
    * A returned `Failure` commits, so its side effects (e.g. revoked sessions) persist.
    *
    * @template T
    * @param Closure(): T $work
    * @return T
    */
   public function transact (Closure $work): mixed
   {
      // :
      return $this->Source->transact(function (Transaction $transaction) use ($work): mixed {
         $previous = $this->Current;
         $this->Current = $transaction;

         try {
            return $work();
         }
         finally {
            $this->Current = $previous;
         }
      });
   }
}
