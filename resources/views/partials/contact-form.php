<?php $contactFlash = flash('/contact'); ?>
<form data-api-form data-reset-on-success action="<?= e(url('/api/contact')) ?>" method="post" class="space-y-5">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block">
            <span class="label">Nom</span>
            <input name="name" type="text" required maxlength="100" autocomplete="name" class="input">
        </label>
        <label class="block">
            <span class="label">E-mail</span>
            <input name="email" type="email" required autocomplete="email" class="input">
        </label>
    </div>
    <label class="block">
        <span class="label">Message</span>
        <textarea name="message" rows="5" required minlength="10" maxlength="2000" placeholder="Votre projet, la pièce qui vous intéresse, vos dimensions…" class="input"></textarea>
        <span data-js-only data-char-count class="mt-1 block text-right font-mono text-xs text-faint">0 / 2000</span>
    </label>

    <p data-form-error class="<?= isset($contactFlash['error']) ? '' : 'hidden ' ?>rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"><?= e($contactFlash['error'] ?? '') ?></p>
    <p data-form-success class="<?= isset($contactFlash['message']) ? '' : 'hidden ' ?>rounded-lg border border-ok/30 bg-ok/10 px-3.5 py-2.5 text-sm text-ok"><?= e($contactFlash['message'] ?? '') ?></p>

    <button type="submit" class="btn btn-primary"><span class="icon text-lg">send</span>Envoyer le message</button>
</form>
