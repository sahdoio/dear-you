<?php

namespace DearYou\Modules\Auth\App\Http;


use Bootgly\WPI\Nodes\HTTP_Server_CLI\Router\Middlewares\RateLimit;


final class RateLimits
{
   public static function login (): RateLimit
   {
      return new RateLimit(
         limit: 10,
         window: 60,
         key: static fn (object $Request): string => "login:{$Request->peer}"
      );
   }

   public static function register (): RateLimit
   {
      return new RateLimit(
         limit: 20,
         window: 600,
         key: static fn (object $Request): string => "register:{$Request->peer}"
      );
   }
}
