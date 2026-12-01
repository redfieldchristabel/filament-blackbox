<?php

use Blackbox\FilamentBlackbox\Tests\TestCase;
use Livewire\Features\SupportTesting\Testable;

uses(TestCase::class)->in(__DIR__);

/**
 * The HTML of the mounted Blackbox slide-over, as rendered by the Livewire
 * update request that mounted the action (Filament's `action-modals` partial).
 *
 * The modal content must be read from that response: rendering it again after
 * the request has finished mounts the nested slide-over component outside of
 * its panel context, which Filament refuses with a 404.
 */
function blackboxSlideOverHtml(Testable $component): string
{
    $html = $component->effects['partials']['action-modals'] ?? null;

    expect($html)->toBeString()->toContain('blackbox-slideover');

    return $html;
}
