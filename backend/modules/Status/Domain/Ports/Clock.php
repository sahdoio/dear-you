<?php

namespace DearYou\Modules\Status\Domain\Ports;


/**
 * Database clock — answers only when the database does.
 */
interface Clock
{
   /**
    * Read the current database time (ISO 8601, UTC).
    */
   public function read (): string;
}
