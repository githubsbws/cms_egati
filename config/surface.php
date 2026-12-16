<?php

/*
 * Front office and back office on different hosts (see App\Helpers\Surface).
 * Set both in .env to turn the split on; leave both empty to serve everything from every host.
 * Each value is the host plus the port when it is not 80/443, exactly as the browser calls it:
 *   local:   WEB_HOST=egati.localhost:8000        ADMIN_HOST=admin.egati.localhost:8000
 *   by IP:   WEB_HOST=192.168.1.10:8000           ADMIN_HOST=192.168.1.10:8001   (give each server its own SESSION_COOKIE)
 *   real:    WEB_HOST=www.egati.co.th             ADMIN_HOST=admin.egati.co.th
 */
return [

    'web_host' => env('WEB_HOST'),

    'admin_host' => env('ADMIN_HOST'),

];
