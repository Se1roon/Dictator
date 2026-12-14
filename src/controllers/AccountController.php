<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/uploads/AvatarProcessor.php';
require_once dirname(__DIR__) . '/uploads/AvatarStorage.php';

/**
 * The signed-in user's own account:
 *   GET  /account                the account page (profile picture and account details)
 *   POST /account/avatar         upload a new profile picture (multipart/form-data, field "avatar")
 *   POST /account/avatar/delete  remove the profile picture
 *   GET  /avatars/{id}           a profile picture, for its owner and for administrators only
 */
final class AccountController extends AppController
{
    private const AVATAR_CACHE_SECONDS = 86400;

    private readonly AvatarStorage $storage;

    public function __construct()
    {
        $this->storage = new AvatarStorage();
    }

    public function show(): void
    {
        $user = $this->requireAuth();

        $this->renderApp('account', [
            'pageTitle' => t('app.page_title', ['page' => t('nav.account')]),
            'activeNav' => 'account',
            'breadcrumbs' => [t('nav.account')],
            'accept' => AvatarProcessor::acceptAttribute(),
            'maxBytes' => AvatarProcessor::MAX_BYTES,
            'limits' => self::avatarLimits(),
        ]);
    }

    public function uploadAvatar(): void
    {
        $user = $this->requireAuth();

        ## ? Over post_max_size PHP drops the whole body, the CSRF token too; say "too large", not "session expired"
        if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
            $this->rejectAvatar($user, new InvalidAvatarException('too_large'));

        $this->requireValidCsrfToken('/account');

        try {
            $path = AvatarProcessor::uploadedPath($_FILES['avatar'] ?? null);
            $originalName = is_string($_FILES['avatar']['name'] ?? null) ? $_FILES['avatar']['name'] : '';

            $webp = (new AvatarProcessor())->process($path, $originalName);
        } catch (InvalidAvatarException $exception) {
            $this->rejectAvatar($user, $exception);
        }

        $name = $this->storage->store($webp);

        try {
            UserRepository::getInstance()->setAvatar($user->id, $name);
        } catch (\Throwable $exception) {
            $this->storage->delete($name); ## ? Don't leave a file no account points to
            throw $exception;
        }

        $this->storage->delete($user->avatar); ## ? The picture it replaces

        Flash::set('success', t('account.flash.avatar_saved'));
        $this->redirect('/account');
    }

    public function deleteAvatar(): void
    {
        $user = $this->requireAuth();
        $this->requireValidCsrfToken('/account');

        if ($user->avatar !== null) {
            UserRepository::getInstance()->setAvatar($user->id, null);
            $this->storage->delete($user->avatar);
        }

        Flash::set('success', t('account.flash.avatar_removed'));
        $this->redirect('/account');
    }

    /**
     * Sends a profile picture. Only its owner and administrators may see it; for anyone else
     * it doesn't exist (404, so the answer doesn't even reveal whether that account has one).
     */
    public function avatar(int $id): void
    {
        $viewer = $this->requireAuth();

        if ($viewer->id !== $id && !$viewer->isAdmin())
            $this->abortNotFound();

        $owner = $viewer->id === $id ? $viewer : UserRepository::getInstance()->findById($id);
        $path = $owner?->avatar !== null ? $this->storage->path($owner->avatar) : null;

        if ($path === null)
            $this->abortNotFound();

        while (ob_get_level() > 0)
            ob_end_clean();

        header('Content-Type: image/webp');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="avatar.webp"');
        header('X-Content-Type-Options: nosniff'); ## ? Never treated as anything but an image
        header("Content-Security-Policy: default-src 'none'; sandbox");
        ## ? Replaces requireAuth()'s no-store: the address changes with every new picture (avatarUrl())
        header('Cache-Control: private, max-age=' . self::AVATAR_CACHE_SECONDS);

        readfile($path);
        exit;
    }

    private function rejectAvatar(User $user, InvalidAvatarException $exception): never
    {
        SecurityLog::event('avatar_rejected', [
            'user_id' => $user->id,
            'reason' => $exception->reason,
            'ip' => $this->clientIp(),
        ]);

        Flash::set('error', t('account.avatar.errors.' . $exception->reason, self::avatarLimits()));
        $this->redirect('/account');
    }

    /**
     * The limits as the messages quote them: {size} "5 MB", {max} "6,000" (pixels).
     *
     * @return array{size: string, max: string}
     */
    private static function avatarLimits(): array
    {
        return [
            'size' => intdiv(AvatarProcessor::MAX_BYTES, 1024 * 1024) . ' MB',
            'max' => Translator::current()->number(AvatarProcessor::MAX_SIDE),
        ];
    }
}
