<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Each authenticated user subscribes to their own private channel
| "private-App.Models.User.{id}" — this is the default channel Laravel
| uses when broadcasting Notifications that implement ShouldBroadcast.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
