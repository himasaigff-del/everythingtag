<?php
require 'vendor/autoload.php';

foreach (Spatie\Image\Enums\Fit::cases() as $case) {
    echo $case->name . PHP_EOL;
}
