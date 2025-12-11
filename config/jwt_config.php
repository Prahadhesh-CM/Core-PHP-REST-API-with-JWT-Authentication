<?php
// JWT Configuration
define('JWT_SECRET_KEY', getenv('JWT_SECRET') ?: 'default-secret-key');
define('JWT_EXPIRY_TIME', getenv('JWT_EXPIRY') ?: 3600); // 1 hour in seconds
define('JWT_ALGORITHM', getenv('JWT_ALGO') ?: 'HS256');
