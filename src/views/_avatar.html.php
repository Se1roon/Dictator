<?php
/**
 * A round avatar: the profile picture, or the name's initials without one.
 * Decorative (the name is always written next to it), so it's hidden from screen readers.
 *
 * Variables: $name, $url (avatarUrl(), may be null), $class (size and colours, e.g. user__avatar).
 */
?>
<span class="<?= e($class) ?><?= $url !== null ? ' avatar-image' : '' ?>" aria-hidden="true"><?php if ($url !== null): ?><img src="<?= e($url) ?>" alt="" width="256" height="256" decoding="async"><?php else: ?><?= e(initials($name)) ?><?php endif; ?></span>
