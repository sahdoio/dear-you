<?php

namespace DearYou\Modules\Shared\Infra;


/**
 * Read access to the project configuration scopes (`configs/<scope>/`).
 */
final class Configs
{
   /**
    * Read one project config scope.
    */
   public static function read (string $scope): null|object
   {
      // :
      return BOOTGLY_PROJECT->Configs?->get($scope);
   }
}
