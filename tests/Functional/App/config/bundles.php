<?php

declare(strict_types=1);

use Phil\SpamProtectionBundle\PhilSpamProtectionBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\AssetMapper\AssetMapperBundle;

return [
    FrameworkBundle::class => ['all' => true],
    AssetMapperBundle::class => ['assets' => true],
    PhilSpamProtectionBundle::class => ['all' => true],
];
