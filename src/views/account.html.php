<?php
/**
 * The signed-in user's account: profile picture and account details.
 * Variables: $user (User), $accept (file name extensions), $maxBytes, $limits (size, max: for the hint).
 */
$hasAvatar = $user->avatar !== null;
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title"><?= e(t('nav.account')) ?></h1>
        <p class="page-header__subtitle"><?= e(t('account.page.subtitle')) ?></p>
    </div>
</header>

<section class="card settings-card" aria-labelledby="avatar-title">
    <header class="settings-card__header">
        <span class="icon icon--user settings-card__icon" aria-hidden="true"></span>
        <div class="settings-card__heading">
            <h2 class="settings-card__title" id="avatar-title"><?= e(t('account.avatar.title')) ?></h2>
            <p class="settings-card__text"><?= e(t('account.avatar.text')) ?></p>
        </div>
    </header>

    <div class="avatar-editor">
        <?= View::render('_avatar', ['name' => $user->name, 'url' => $user->avatarUrl(), 'class' => 'avatar-editor__preview']) ?>

        <form class="avatar-editor__form" action="/account/avatar" method="post" enctype="multipart/form-data" data-validate>
            <?= Csrf::field() ?>

            <div class="form__field">
                <label class="form__label" for="avatar"><?= e(t($hasAvatar ? 'account.avatar.choose_new' : 'account.avatar.choose')) ?></label>
                <input class="form__file" type="file" id="avatar" name="avatar" accept="<?= e($accept) ?>" required
                       aria-describedby="avatar-hint"
                       data-max-bytes="<?= $maxBytes ?>"
                       <?= errorMessages([
                           'required' => t('account.avatar.errors.missing'),
                           'type' => t('account.avatar.errors.type'),
                           'too_large' => t('account.avatar.errors.too_large', $limits),
                       ]) ?>>
                <p class="form__hint" id="avatar-hint"><?= e(t('account.avatar.hint', $limits)) ?></p>
            </div>

            <div class="avatar-editor__actions">
                <button class="button" type="submit">
                    <span class="icon icon--upload" aria-hidden="true"></span>
                    <?= e(t('account.avatar.upload')) ?>
                </button>
                <?php if ($hasAvatar): ?>
                    <button class="button button--secondary" type="submit" form="avatar-delete-form">
                        <span class="icon icon--x" aria-hidden="true"></span>
                        <?= e(t('account.avatar.remove')) ?>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<section class="card settings-card" aria-labelledby="details-title">
    <header class="settings-card__header">
        <span class="icon icon--settings settings-card__icon" aria-hidden="true"></span>
        <div class="settings-card__heading">
            <h2 class="settings-card__title" id="details-title"><?= e(t('account.details.title')) ?></h2>
            <p class="settings-card__text"><?= e(t('account.details.text')) ?></p>
        </div>
    </header>

    <dl class="account-details">
        <div class="account-details__row">
            <dt><?= e(t('account.details.name')) ?></dt>
            <dd><?= e($user->name) ?></dd>
        </div>
        <div class="account-details__row">
            <dt><?= e(t('account.details.email')) ?></dt>
            <dd class="mono"><?= e($user->email) ?></dd>
        </div>
        <div class="account-details__row">
            <dt><?= e(t('account.details.role')) ?></dt>
            <dd><span class="role-badge role-badge--<?= e($user->role->value) ?>"><?= e($user->role->label()) ?></span></dd>
        </div>
        <div class="account-details__row">
            <dt><?= e(t('account.details.language')) ?></dt>
            <dd>
                <?= e(Translator::LOCALES[$user->locale] ?? $user->locale) ?>
                <span class="account-details__hint"><?= e(t('account.details.language_hint')) ?></span>
            </dd>
        </div>
        <?php if ($user->createdAt !== null): ?>
            <div class="account-details__row">
                <dt><?= e(t('account.details.member_since')) ?></dt>
                <dd><?= e(formatDate($user->createdAt)) ?></dd>
            </div>
        <?php endif; ?>
    </dl>
</section>

<?php if ($hasAvatar): ?>
    <form id="avatar-delete-form" action="/account/avatar/delete" method="post" hidden>
        <?= Csrf::field() ?>
    </form>
<?php endif; ?>
