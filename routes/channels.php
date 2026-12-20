<?php

use App\Models\Chat;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.{chatId}', function ($user, $chatId) {
    $chat = Chat::find($chatId);

    return $chat && (
        (int) $user->id === (int) $chat->customer_id
        || ($user->isAdminOrAgent() && $user->hasPermission('manage_chat'))
    );
});

Broadcast::channel('admin.chats', function ($user) {
    return $user->isAdminOrAgent() && $user->hasPermission('manage_chat');
});

Broadcast::channel('admin.orders', function ($user) {
    return $user->isAdminOrAgent() && $user->hasPermission('process_orders');
});
