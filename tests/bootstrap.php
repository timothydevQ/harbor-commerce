<?php
/**
 * Unit tests cover the pure domain classes (no WordPress loaded): shipping math,
 * checkout field rules, webhook signatures, login throttling, security headers, money.
 * WordPress-coupled behaviour is covered by tests/smoke against the Docker stack.
 */

require dirname( __DIR__ ) . '/vendor/autoload.php';
