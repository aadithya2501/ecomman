<?php

namespace App\Support\Ui;

/** Which layout a form view renders into: just the form for a pop-up, the full app page otherwise. */
final class Layout
{
    public static function forRequest(): string
    {
        return request()->hasHeader('X-Modal') ? 'layouts.modal' : 'layouts.app';
    }
}
