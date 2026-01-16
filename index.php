<?php
require_once __DIR__.'/vendor/autoload.php';

use App\Database\MySQLDatabase;
use App\Services\ProductServices;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();
$mysql = new MySQLDatabase($_ENV['DB_USER'],$_ENV['DB_PASS'],$_ENV['DB_HOST'],$_ENV['DB_SCHEMA']);
$productService = new ProductServices($mysql);
$products = $productService->getProducts();
var_dump($products);
foreach($products as $product){
    if ($product['isStockLow']) {
        echo "<li style='color:red'>" . $product['name'] . " - $" . $product['final_price'] . " (¡Poco Stock!)</li>";
    } else {
        echo "<li>" . $product['name'] . " - $" . $product['final_price'] . "</li>";
    }
}