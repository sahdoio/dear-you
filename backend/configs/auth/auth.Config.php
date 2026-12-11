<?php

use Bootgly\API\Environment\Configs\Config;
use Bootgly\API\Environment\Configs\Config\Types;


return new Config(scope: 'auth')
   ->JWT
      // ! HS256 signing secret — at least 32 bytes; no default on purpose
      ->Secret->bind(key: 'AUTH_JWT_SECRET', default: '')
      ->Issuer->bind(key: 'AUTH_JWT_ISSUER', default: 'dear-you')
      ->up()
   ->Access
      ->TTL->bind(key: 'AUTH_ACCESS_TTL', default: 900, cast: Types::Integer)
      ->up()
   ->Refresh
      ->TTL->bind(key: 'AUTH_REFRESH_TTL', default: 2592000, cast: Types::Integer)
      ->up();
