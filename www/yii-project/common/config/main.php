<?php

return [
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'mysql:host=yii_mysql;dbname=yii',
            'username' => 'yii',
            'password' => 'yii',
            'charset' => 'utf8',
        ],
        'imageMagick' => [
            'class' => 'common\components\ImageMagick',
            'tempDir' => '@runtime/temp',
            'maxQuality' => 95,
            'maxColors' => 256,
            'defaultFormat' => 'jpeg',
        ],
    ],
];
