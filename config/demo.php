<?php

return [
    // Mode demo membatasi baris unggahan agar impor besar tidak membebani server.
    'enabled' => (bool) env('DEMO_MODE', false),
    'upload_max_rows' => (int) env('DEMO_UPLOAD_MAX_ROWS', 500),
];
