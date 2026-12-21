<?php

namespace DearYou\Modules\Status\App\UseCases;


use DearYou\Modules\Status\Domain\Ports\Clock;


/**
 * Prove that the API reaches its database.
 */
final class CheckStatus
{
   // * Config
   private Clock $Clock;


   public function __construct (Clock $Clock)
   {
      // * Config
      $this->Clock = $Clock;
   }

   /**
    * @return string The database time.
    */
   public function execute (): string
   {
      // :
      return $this->Clock->read();
   }
}
