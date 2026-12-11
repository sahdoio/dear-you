<?php

use Bootgly\ACI\Tests\Suite;


return new Suite(
   // * Config
   autoBoot: __DIR__,
   autoInstance: true,
   autoReport: true,
   autoSummarize: true,
   exitOnFailure: true,
   // * Data
   suiteName: 'Unit',
   tests: [
      '1.1-accounts-normalize',
      '1.2-grant-export',
      '1.3-problem-shape',
   ]
);
