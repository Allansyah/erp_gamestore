<?php

return [
    /*
    | Kill switch top-up. Default false: order, webhook top-up/Ditusi, sync dan
    | panggilan API Ditusi diblokir. Hanya diaktifkan atas persetujuan owner (Phase 6).
    */
    'enabled' => (bool) env('TOPUP_ENABLED', false),
];
