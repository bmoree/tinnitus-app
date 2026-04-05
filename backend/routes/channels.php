<?php

use Illuminate\Support\Facades\Broadcast;

// Private user channel — WS-02: user can only subscribe to own channel (SC-6)
Broadcast::channel('user.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
}, ['guards' => ['sanctum']]);

// Presence channel scaffold — WS-04: for multi-user products
// WARNING: This scaffold authorizes any authenticated user to join any session.
// In your product, add logic to verify the user belongs to this session:
//   return $user->sessions()->where('id', $sessionId)->exists()
//       ? ['id' => $user->id, 'name' => $user->name]
//       : false;
Broadcast::channel('{product}.session.{sessionId}', function ($user, $product, $sessionId) {
    return ['id' => $user->id, 'name' => $user->name];
}, ['guards' => ['sanctum']]);
