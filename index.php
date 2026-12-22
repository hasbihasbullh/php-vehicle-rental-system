<?php

ob_start();
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/helpers/Functions.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Vehicle.php';
require_once __DIR__ . '/classes/Car.php';
require_once __DIR__ . '/classes/Motorcycle.php';
require_once __DIR__ . '/classes/Bus.php';
require_once __DIR__ . '/classes/VehicleFactory.php';
require_once __DIR__ . '/classes/VehicleManager.php';
require_once __DIR__ . '/classes/Customer.php';
require_once __DIR__ . '/classes/Rental.php';

initLanguage();

$db = (new Database())->connect();
$auth = new Auth($db);

if (!$auth->check()) {
    redirect('login.php');
}

$routes = [
    'dashboard'     => ['title' => __('nav.dashboard'),     'view' => __DIR__ . '/views/dashboard/index.php'],
    'vehicles'      => ['title' => __('nav.vehicles'),      'view' => __DIR__ . '/views/vehicle/index.php'],
    'customers'     => ['title' => __('nav.customers'),     'view' => __DIR__ . '/views/customer/index.php'],
    'rentals'       => ['title' => __('nav.rentals'),       'view' => __DIR__ . '/views/rental/index.php'],
    'rental-create' => ['title' => __('nav.rental_create'), 'view' => __DIR__ . '/views/rental/create.php'],
    'receipt'       => ['title' => __('nav.receipt'),       'view' => __DIR__ . '/views/rental/receipt.php'],
    'simulator'     => ['title' => __('nav.simulator'),     'view' => __DIR__ . '/views/simulator/index.php'],
    'reports'       => ['title' => __('nav.reports'),       'view' => __DIR__ . '/views/report/index.php'],
];

$page = $_GET['page'] ?? 'dashboard';
if (!isset($routes[$page])) {
    $page = 'dashboard';
}

$pageTitle = $routes[$page]['title'];
$viewFile = $routes[$page]['view'];

require __DIR__ . '/views/layouts/header.php';
require $viewFile;
require __DIR__ . '/views/layouts/footer.php';

ob_end_flush();
