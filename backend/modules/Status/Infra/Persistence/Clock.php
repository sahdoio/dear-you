<?php

namespace DearYou\Modules\Status\Infra\Persistence;


use RuntimeException;

use DearYou\Modules\Shared\Infra\Database;
use DearYou\Modules\Status\Domain\Ports\Clock as ClockPort;


/**
 * PostgreSQL clock.
 */
final class Clock implements ClockPort
{
   // * Config
   private Database $Database;


   public function __construct (Database $Database)
   {
      // * Config
      $this->Database = $Database;
   }

   public function read (): string
   {
      $Transaction = $this->Database->Transaction;
      $Operation = $Transaction->await($Transaction->query(
         "SELECT to_char(now() AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"Z\"') AS time"
      ));
      // ?
      if ($Operation->error !== null || $Operation->Result === null) {
         throw new RuntimeException($Operation->error ?? 'The database clock did not answer.');
      }

      // :
      return (string) $Operation->Result->cell;
   }
}
