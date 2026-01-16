<?php
require_once __DIR__.'/vendor/autoload.php';

use App\Database\MySQLDatabase;
use App\Services\ProductServices;

$mysql = new MySQLDatabase("homely","secret","localhost","isotool");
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