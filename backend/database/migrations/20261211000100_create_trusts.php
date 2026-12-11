<?php

use Bootgly\ADI\Databases\SQL\Builder\Expression;
use Bootgly\ADI\Databases\SQL\Schema\Auxiliaries\Keys;
use Bootgly\ADI\Databases\SQL\Schema\Auxiliaries\Types;
use Bootgly\ADI\Databases\SQL\Schema\Blueprint;
use Bootgly\ADI\Databases\SQL\Schema\Migrating;
use Bootgly\ADI\Databases\SQL\Schema\Migration;


/**
 * Refresh-token device series (`Bootgly\API\Security\Tokens\Trust` store):
 * stable selector + sha256 digests of the current and previous validators.
 */
return new Migration(
   Up: function (Migrating $Schema) {
      return [
         $Schema->create('trusts', function (Blueprint $Table): void {
            $Table->add('id', Types::BigInteger)
               ->generate()
               ->constrain(Keys::Primary);
            $Table->add('selector', Types::String)
               ->limit(16)
               ->constrain(Keys::Unique);
            // ! sha256 hex digest of the rotating validator
            $Table->add('verifier', Types::String)
               ->limit(64);
            // ! Digest of the immediately previous validator (reuse detection)
            $Previous = $Table->add('previous', Types::String)->limit(64);
            $Previous->nullable = true;
            $Table->add('user_id', Types::BigInteger)
               ->reference('users', 'id');
            // ! Epoch seconds
            $Rotated = $Table->add('rotated', Types::BigInteger);
            $Rotated->nullable = true;
            $Table->add('expires', Types::BigInteger);
            $Table->add('created_at', Types::Timestamp)->default = new Expression('CURRENT_TIMESTAMP');
         }),
         $Schema->index('trusts', 'user_id')
      ];
   },
   Down: function (Migrating $Schema) {
      return $Schema->drop('trusts');
   }
);
