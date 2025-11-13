<?php

use Illuminate\Support\Facades\Broadcast;

// Public notification channel (no authentication required)
Broadcast::channel('notifications', function () {
    return true;
});