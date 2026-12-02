<?php

// config/audit.php
// Audit log of the back office (admin_menus id 6): who did what, when. Rows older than retention_days are deleted by `php artisan audit:prune` (scheduled daily).

return [

    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    // Times are stored in UTC and shown in this time zone
    'timezone' => 'Asia/Bangkok',

    // A changed value is stored (old and new) only when it is this short; longer text is logged by field name only
    'max_value_length' => 120,

];
