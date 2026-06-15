<?php

declare(strict_types=1);

use Satheez\LaravelSettings\Contracts\Settings;

it('keeps the v1 helper functions as compatibility wrappers', function (): void {
    expect(settings(['helper.array' => true]))->toBeTrue()
        ->and(settings('helper.array'))->toBeTrue();

    settings_set('helper.set', false);

    expect(settings_get('helper.set', 'fallback'))->toBeFalse()
        ->and(app(Settings::class)->all())->toBe([
            'helper.array' => true,
            'helper.set' => false,
        ]);
});
