<?php

declare(strict_types=1);

/*
| The inbox page, the bell, the preferences page and the digest email.
| Publish with php artisan vendor:publish --tag=inbox-lang and edit
| lang/vendor/inbox/{locale}/inbox.php.
*/

return [
    // The layout and the bell
    'notifications' => 'Notifications',
    'preferences' => 'Preferences',
    'powered_by' => 'Powered by :link by Ruvelo',
    'bell_unread' => ':label, :count unread',
    'mark_all_read' => 'Mark all as read',
    'view_all' => 'View all',
    'unread' => 'Unread',
    'caught_up' => 'You’re all caught up',
    'caught_up_hint' => 'New notifications will show up here.',

    // The inbox page
    'new_notifications' => 'New notifications',
    'new_count' => ':count new notification.|:count new notifications.',
    'show_them' => 'Show them',
    'you_have' => 'You have :unread.',
    'n_unread' => ':count unread',
    'caught_up_sentence' => 'You’re all caught up.',
    'show' => 'Show',
    'all' => 'All',
    'type' => 'Type',
    'all_types' => 'All types',
    'filter' => 'Filter',
    'unread_label' => 'Unread:',
    'mark_read' => 'Mark as read',
    'mark_read_named' => 'Mark “:title” as read',
    'mark_unread' => 'Mark as unread',
    'mark_unread_named' => 'Mark “:title” as unread',
    'delete' => 'Delete',
    'delete_named' => 'Delete “:title”',
    'nothing_of_type' => 'Nothing of this type',
    'nothing_of_type_unread' => 'Nothing of this type unread',
    'show_every_type' => 'Show every type',
    'nothing_unread' => 'Nothing unread.',
    'see_everything' => 'See everything',
    'no_notifications' => 'No notifications yet',
    'no_notifications_hint' => 'When something needs your attention, like a payment or a mention, it shows up here.',
    'pages' => 'Pages',
    'page_of' => 'Page :page of :pages',
    'newer' => 'Newer',
    'older' => 'Older',
    'today' => 'Today',
    'yesterday' => 'Yesterday',
    'notification' => 'Notification',

    // The preferences page
    'preferences_title' => 'Notification preferences',
    'preferences_intro' => 'Choose how you hear about each kind of update. Changes apply to new notifications.',
    'back' => 'Back to notifications',
    'nothing_to_set' => 'Nothing to set up yet',
    'nothing_to_set_hint' => 'Every notification is on. Options show up here once the app lets you choose.',
    'digest_title' => 'Email digest',
    'digest_description' => 'A single email summarising what you haven’t read yet. Never sent when there’s nothing new.',
    'digest_options' => [
        'none' => 'Off',
        'daily' => 'Daily',
        'weekly' => 'Weekly',
    ],
    'always_on' => 'Always on',
    'not_available' => 'Not available',
    'save' => 'Save preferences',
    'always_on_note' => 'Types marked “Always on” can’t be turned off.',

    // After an action
    'marked_read' => 'Marked as read.',
    'marked_unread' => 'Marked as unread.',
    'marked_all' => '{0} Nothing to mark: you’re all caught up.|{1} Marked 1 notification as read.|[2,*] Marked :count notifications as read.',
    'deleted' => 'Notification deleted.',
    'no_changes' => 'No changes to save.',
    'saved' => 'Preferences saved.',
    'sign_in' => 'Sign in to see your notifications.',
    'invalid_preferences' => 'Each type maps channel names to true or false.',

    // The digest email
    'digest' => [
        'subject' => 'You have :count unread notification|You have :count unread notifications',
        'intro' => 'One notification came in :period that you haven’t read yet.|:count notifications came in :period that you haven’t read yet.',
        'periods' => [
            'daily' => 'over the last day',
            'weekly' => 'over the last week',
            'other' => 'since your last digest',
        ],
        'more' => '…and :count more.',
        'open' => 'Open your inbox',
        'why' => 'You get this email :frequency because you asked for it.',
        'change' => 'Change or stop it',
        'frequencies' => [
            'daily' => 'daily',
            'weekly' => 'weekly',
        ],
    ],
];
