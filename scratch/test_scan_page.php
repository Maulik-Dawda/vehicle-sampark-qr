<?php
// scratch/test_scan_page.php - Reproduce blank page on scan.php

error_reporting(E_ALL);
ini_set('display_errors', '1');

$_GET['code'] = 'QRC-C6C3-D852';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../scan.php';
