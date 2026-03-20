<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('private-chanel.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
