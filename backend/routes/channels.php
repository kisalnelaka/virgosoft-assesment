<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('user.{id}', function ($user, $id) {
    // Hard identity check: user can only subscribe to their own channel.
    return (int)$user->id === (int)$id;
});
