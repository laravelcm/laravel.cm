<?php

declare(strict_types=1);

return [
    'article' => [
        'created' => 'Your article has been created.',
        'submitted' => 'Thank you for submitting your article. We will only contact you once we have accepted your article.',
        'updated' => 'Your article has been updated.',
        'deleted' => 'Your article has been deleted.',
    ],

    'thread' => [
        'created' => 'Thread was successfully created.',
        'updated' => 'Thread was successfully updated.',
        'deleted' => 'Thread was successfully deleted.',
        'best_reply' => 'You have accepted this solution as the best answer for this thread.',
        'subscribe' => 'You are now subscribed to this thread.',
        'unsubscribe' => 'You have unsubscribed from this thread.',
    ],

    'exceptions' => [
        'unverified_user' => 'You are not authorized to do this. Your e-mail is not verified',
        'spam_exist' => 'Spam already reported.',
        'approved_article' => 'An approved article cannot be updated.',
    ],

    'reply' => [
        'created' => 'Answer successfully added.',
        'updated' => 'Successfully updated answer.',
        'deleted' => 'Reply successfully deleted.',
    ],

    'error' => 'Oops! You\'ve got errors.',

    'user' => [
        'banned_title' => 'The user has been banned.',
        'banned_body' => 'The user has been notified that he has been banned',
        'unbanned_title' => 'The user has been un-banned',
        'unbanned_body' => 'The user has been notified that he can log in again.',
        'cannot_ban_title' => 'Unable to ban',
        'cannot_ban_body' => 'This user is already banned.',
        'cannot_ban_admin' => 'You cannot ban an administrator.',
        'password_changed' => 'You have been successfully updated your password',
        'profile_updated' => 'You have successfully updated your profile',
    ],

    'spam_send' => 'Your report has been sent successfully',

    'discussion' => [
        'created' => 'Discussion was successfully created.',
        'updated' => 'Discussion was successfully updated.',
        'deleted' => 'Discussion was successfully deleted.',
        'converted' => 'Discussion was successfully converted to a thread.',
        'save_comment' => 'Your comment has been saved',
        'delete_comment' => 'Your comment has been deleted',
    ],

    'sponsor_error_title' => 'Payment error',
    'sponsor_error_body' => 'Unable to process payment, please try again later. Thank you',

    'database' => [
        'mark_as_read' => 'This notification has been marked as read.',
        'mark_as_read_action' => 'Mark as read',
        'mark_all_as_read' => 'All notifications have been marked as read.',
        'mark_all_as_read_action' => 'Mark all as read',
        'no_notifications' => 'No notifications',
        'no_notifications_message' => 'You have no unread notifications at the moment.',
        'mentioned_in' => 'mentioned you in',
        'new_reply_in' => 'New reply in',
        'new_notification' => 'New notification',
        'article_declined' => 'Your article was declined:',
        'unauthorized_action' => 'This action is unauthorized.',
    ],
];
