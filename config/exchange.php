<?php

return [
    // Seconds a helper's claim request waits on the server for a new job (instant hand-off).
    // Each waiting helper holds one PHP worker that long; 0 = answer at once (helpers ask every 15 s).
    'claim_wait_seconds' => (int) env('EXCHANGE_CLAIM_WAIT_SECONDS', 20),
];
