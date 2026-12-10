<?php

return [
    'title' => 'Email history',
    'intro' => 'Review email activity for user accounts and invitations.',
    'for_user' => 'Email history for :name',
    'recent' => 'The five most recent email attempts for this account.',
    'view_all' => 'View full history',
    'help' => 'Transport acceptance means the mail service accepted the message. Inbox delivery can only be verified by the mail provider. This history starts when email tracking is enabled.',
    'recipient' => 'Recipient',
    'kind' => 'Email type',
    'status' => 'Delivery status',
    'date' => 'Recorded at',
    'updated' => 'Last updated',
    'search' => 'Search by recipient email',
    'empty' => 'No email records found',
    'profile_empty_hint' => 'Password resets, invitations, and other account emails will appear here.',
    'empty_hint' => 'Delivery attempts appear here as emails are processed. Adjust the search or filters to widen the results.',
    'failed' => 'Email history could not be loaded.',
    'all' => 'All',
    'back' => 'Back',
    'kinds' => ['reset' => 'Password reset', 'invitation' => 'Invitation', 'other' => 'Other email'],
    'statuses' => ['total' => 'Total attempts', 'queued' => 'Queued', 'accepted' => 'Accepted by mail service', 'failed' => 'Failed', 'skipped' => 'Skipped', 'logged' => 'Recorded by test mailer'],
];
