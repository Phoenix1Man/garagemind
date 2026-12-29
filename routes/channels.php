<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// AI diagnosis updates: workshop staff only (admin, mechanic). Customers get a 403.
Broadcast::channel('workshop', function (User $user) {
    return $user->isStaff();
});
