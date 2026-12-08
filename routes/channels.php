<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels (Web Echo & Mobile WebSocket — Reverb / Pusher)
|--------------------------------------------------------------------------
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('atasan.{karyawanId}', function ($user, $karyawanId) {
    return $user->karyawan_id && (int) $user->karyawan_id === (int) $karyawanId;
});

Broadcast::channel('admin.attendance', function ($user) {
    return $user->role === 'admin';
});
