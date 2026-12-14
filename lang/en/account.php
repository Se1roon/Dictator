<?php

/**
 * The account page: profile picture and account details.
 */
return [
    'account.page.subtitle' => 'Your profile picture and the details of your account.',

    'account.avatar.title' => 'Profile picture',
    'account.avatar.text' => 'Shown next to your name in the app. Only you and administrators can see it.',
    'account.avatar.choose' => 'Choose a picture',
    'account.avatar.choose_new' => 'Choose a new picture',
    'account.avatar.hint' => 'JPG, PNG or WebP, up to {size}. It is cropped to a square and saved without metadata such as the place a photo was taken.',
    'account.avatar.upload' => 'Upload picture',
    'account.avatar.remove' => 'Remove picture',

    'account.avatar.errors.missing' => 'Choose a picture to upload.',
    'account.avatar.errors.upload_failed' => 'The upload didn\'t finish. Please try again.',
    'account.avatar.errors.empty' => 'The file is empty.',
    'account.avatar.errors.too_large' => 'The file is too large. Pictures can be up to {size}.',
    'account.avatar.errors.type' => 'This file isn\'t a JPG, PNG or WebP picture.',
    'account.avatar.errors.extension' => 'The file name doesn\'t match what the file is. Use .jpg, .png or .webp for the matching type.',
    'account.avatar.errors.dimensions' => 'The picture is too big. It can be at most {max} pixels on each side.',

    'account.flash.avatar_saved' => 'Your profile picture has been updated.',
    'account.flash.avatar_removed' => 'Your profile picture has been removed.',

    'account.details.title' => 'Account details',
    'account.details.text' => 'Who you are signed in as.',
    'account.details.name' => 'Name',
    'account.details.email' => 'Email',
    'account.details.role' => 'Role',
    'account.details.language' => 'Language',
    'account.details.language_hint' => 'Change it with the EN / PL switch. Emails follow it too.',
    'account.details.member_since' => 'Member since',
];
