<?php

namespace DearYou\Modules\Auth\Domain;


/**
 * An account together with the token pair of its newly opened device session.
 */
final class Session
{
   // * Data
   public private(set) Account $Account;
   public private(set) Grant $Grant;


   public function __construct (Account $Account, Grant $Grant)
   {
      // * Data
      $this->Account = $Account;
      $this->Grant = $Grant;
   }
}
