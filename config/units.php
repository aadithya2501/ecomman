<?php

// Known unit codes used by business-type presets: [name, allows decimals].
// A shop can add its own units; unknown preset codes get name = code.
return [
    'pcs' => ['Pieces', false],
    'box' => ['Box', false],
    'pack' => ['Pack', false],
    'ream' => ['Ream', false],
    'dozen' => ['Dozen', false],
    'set' => ['Set', false],
    'coil' => ['Coil', false],
    'm' => ['Metre', true],
    'ft' => ['Feet', true],
    'kg' => ['Kilogram', true],
];
