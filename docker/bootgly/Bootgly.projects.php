<?php

// Bootgly project registry (security allow-list) for the Dear You stack.
// Mounted read-only at /bootgly/projects/Bootgly.projects.php by docker-compose.
return [
   'DearYou' => ['interfaces' => ['WPI']],
];
