<?php

use Bootgly\API\Environment\Configs\Config;


return new Config(scope: 'app')
   ->Environment->bind(key: 'APP_ENV', default: 'development')
   // ! Front-end origin allowed by CORS (Next.js app)
   ->Web->bind(key: 'APP_WEB_ORIGIN', default: 'http://localhost:3000');
