<?php

use Bootgly\ADI\Databases\SQL\Config as ADIConfig;
use Bootgly\API\Environment\Configs\Config;
use Bootgly\API\Environment\Configs\Config\Types;


return new Config(scope: 'database')
   ->Enabled->bind(key: 'DB_ENABLED', default: true, cast: Types::Boolean)
   ->Default->bind(key: 'DB_CONNECTION', default: ADIConfig::DEFAULT_DRIVER)
   ->Connections
      ->PostgreSQL
         ->Driver->bind(key: '', default: ADIConfig::DEFAULT_DRIVER)
         ->Host->bind(key: 'DB_HOST', default: 'db')
         ->Port->bind(key: 'DB_PORT', default: ADIConfig::DEFAULT_PORT, cast: Types::Integer)
         ->Database->bind(key: 'DB_NAME', default: 'dearyou')
         ->Username->bind(key: 'DB_USER', default: 'dearyou')
         ->Password->bind(key: 'DB_PASS', default: '')
         ->Timeout->bind(key: 'DB_TIMEOUT', default: ADIConfig::DEFAULT_TIMEOUT, cast: Types::Float)
         ->Statements->bind(key: 'DB_STATEMENTS', default: ADIConfig::DEFAULT_STATEMENTS, cast: Types::Integer)
         ->Secure
            ->Mode->bind(key: 'DB_SSLMODE', default: 'disable')
            ->Verify->bind(key: 'DB_SSLVERIFY', default: null, cast: Types::Boolean)
            ->Peer->bind(key: 'DB_SSLPEER', default: null)
            ->CAFile->bind(key: 'DB_SSLCAFILE', default: ADIConfig::DEFAULT_SECURE_CAFILE)
            ->up()
         ->Pool
            ->Min->bind(key: 'DB_POOL_MIN', default: ADIConfig::DEFAULT_POOL_MIN, cast: Types::Integer)
            ->Max->bind(key: 'DB_POOL_MAX', default: ADIConfig::DEFAULT_POOL_MAX, cast: Types::Integer)
            ->up()
         ->up()
      ->up();
