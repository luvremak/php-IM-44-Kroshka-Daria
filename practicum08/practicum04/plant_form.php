<form class="card" method="post" action="<?= e($formAction) ?>">
    <?= csrfField() ?>
    <h2><?= e($formTitle) ?></h2>

    <?php if (!empty($formId)): ?>
        <input type="hidden" name="id" value="<?= (int) $formId ?>">
    <?php endif; ?>

    <div class="field">
        <label for="name">Назва</label>
        <input type="text" id="name" name="name" value="<?= e($values['name']) ?>" maxlength="100" required>
        <?php if (isset($errors['name'])): ?>
            <p class="error"><?= $errors['name'] ?></p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="watering_interval_days">Інтервал поливу, днів</label>
        <input type="number" id="watering_interval_days" name="watering_interval_days" min="1" max="365" step="1" value="<?= e($values['watering_interval_days']) ?>" required>
        <?php if (isset($errors['watering_interval_days'])): ?>
            <p class="error"><?= $errors['watering_interval_days'] ?></p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="last_watered_at">Останній полив</label>
        <input type="date" id="last_watered_at" name="last_watered_at" max="<?= date('Y-m-d') ?>" value="<?= e($values['last_watered_at']) ?>" required>
        <?php if (isset($errors['last_watered_at'])): ?>
            <p class="error"><?= $errors['last_watered_at'] ?></p>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn--primary"><?= e($formButton) ?></button>
</form>
