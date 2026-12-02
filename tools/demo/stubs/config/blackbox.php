<?php

use App\Filament\Resources\Posts\PostResource;
use App\Models\Comment;
use App\Models\Post;

// Demo config: the package defaults plus a mapping for the demo models.
$config = require base_path('vendor/redfieldchristabel/filament-blackbox/config/blackbox.php');

$config['register_assets'] = true;
$config['resources'][Post::class] = [
    'label' => 'Post',
    'badge_class' => 'fi-color-primary',
    'resource' => PostResource::class,
    'relations' => ['comments' => ''],
];
$config['resources'][Comment::class] = [
    'label' => 'Comment',
    'badge_class' => 'fi-color-info',
];

return $config;
