<?php
declare(strict_types=1);

return [
    'users' => [
        [
            'name' => 'username',
            'definition' => "VARCHAR(40) NULL AFTER `full_name`",
        ],
        [
            'name' => 'dob',
            'definition' => "DATE NULL AFTER `phone`",
        ],
        [
            'name' => 'failed_login_attempts',
            'definition' => "INT NOT NULL DEFAULT 0 AFTER `balance`",
        ],
        [
            'name' => 'locked_until',
            'definition' => "DATETIME NULL AFTER `failed_login_attempts`",
        ],
        [
            'name' => 'last_login_ip',
            'definition' => "VARCHAR(64) NULL AFTER `locked_until`",
        ],
        [
            'name' => 'last_login_at',
            'definition' => "DATETIME NULL AFTER `last_login_ip`",
        ],
    ],
    'transactions' => [
        [
            'name' => 'note',
            'definition' => "VARCHAR(255) NULL AFTER `amount`",
        ],
    ],
];
