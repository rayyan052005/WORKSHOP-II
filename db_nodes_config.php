<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * UniFood Distributed Multi-DBMS Node Configuration
 * Loads gitignored local overrides from db_nodes_config.local.php when present.
 */
$localNodesFile = __DIR__ . '/db_nodes_config.local.php';
if (is_file($localNodesFile)) {
    return include $localNodesFile;
}

return [
    'unifood_pg' => [
        'label'   => 'UniFood Master (PostgreSQL)',
        'owner'   => 'Cloud Master Hub',
        'driver'  => 'pgsql',
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int)(getenv('DB_PORT') ?: 5432),
        'dbname'  => getenv('DB_DATABASE') ?: 'unifood',
        'user'    => getenv('DB_USERNAME') ?: 'postgres',
        'pass'    => getenv('DB_PASSWORD') ?: '',
        'tables'  => 'All 15 tables (Master)',
        'enabled' => true,
    ],
    'deliveryfood_mariadb' => [
        'label'   => 'DELIVERYFOOD (MariaDB)',
        'owner'   => 'Friend · Sellers & Riders',
        'driver'  => 'mariadb',
        'host'    => getenv('NODE_DELIVERYFOOD_HOST') ?: '10.242.97.73',
        'port'    => 3306,
        'dbname'  => 'DELIVERYFOOD',
        'user'    => getenv('NODE_DELIVERYFOOD_USER') ?: '',
        'pass'    => getenv('NODE_DELIVERYFOOD_PASS') ?: '',
        'tables'  => 'seller, rider',
        'enabled' => (bool)getenv('NODE_DELIVERYFOOD_PASS'),
    ],
    'project_db_mysql' => [
        'label'   => 'project_db (MySQL 8)',
        'owner'   => 'Friend · Promos & Promo Items',
        'driver'  => 'mysql',
        'host'    => getenv('NODE_PROJECTDB_HOST') ?: '10.242.97.70',
        'port'    => 3306,
        'dbname'  => 'project_db',
        'user'    => getenv('NODE_PROJECTDB_USER') ?: '',
        'pass'    => getenv('NODE_PROJECTDB_PASS') ?: '',
        'tables'  => 'promos, promo_items',
        'enabled' => (bool)getenv('NODE_PROJECTDB_PASS'),
    ],
    'food_delivery_mysql' => [
        'label'   => 'food_delivery_system (MySQL 8)',
        'owner'   => 'Friend · Users & Menu Items',
        'driver'  => 'mysql',
        'host'    => getenv('NODE_FOODDELIVERY_HOST') ?: '10.242.97.71',
        'port'    => 3306,
        'dbname'  => 'food_delivery_system',
        'user'    => getenv('NODE_FOODDELIVERY_USER') ?: '',
        'pass'    => getenv('NODE_FOODDELIVERY_PASS') ?: '',
        'tables'  => 'users, menu_items, customer, food',
        'enabled' => (bool)getenv('NODE_FOODDELIVERY_PASS'),
    ],
    'orderfood_mssql' => [
        'label'   => 'DB_orderfood (MS SQL Server)',
        'owner'   => 'Friend · Orders & Order Items',
        'driver'  => 'sqlsrv',
        'host'    => getenv('NODE_ORDERFOOD_HOST') ?: '10.242.97.69',
        'port'    => 1433,
        'dbname'  => 'DB_orderfood',
        'user'    => getenv('NODE_ORDERFOOD_USER') ?: '',
        'pass'    => getenv('NODE_ORDERFOOD_PASS') ?: '',
        'tables'  => 'orders, order_items / ORDER, ORDER_FOOD',
        'enabled' => (bool)getenv('NODE_ORDERFOOD_PASS'),
    ],
];
