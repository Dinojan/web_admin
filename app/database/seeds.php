<?php
// app/database/seeds.php

return [
    'users' => [
        [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'),
        ],
    ],
];