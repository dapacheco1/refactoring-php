<?php

namespace App\Services;
use App\Database\Database;

class ProductServices{

    private $db;
    public function __construct(Database $connection)
    {
        $this->db = $connection;
    }

    public function getProducts(){
        $resultsSQL = $this->db->rawQuery("SELECT * FROM products LIMIT 10");
        $results = $this->calculateFinalPrice($resultsSQL);
        return $results;
    }

    private function calculateFinalPrice($resultsSQL){
        $results = [];
        foreach($resultsSQL as $row){
            $precio_final = $row['price'] * 1.21; 
            $results[] = [
                'name'=> $row['name'],
                'price'=> $row['price'],
                'stock' => $row['stock'],
                'final_price' => $precio_final,
                'isStockLow' =>  $this->isStockLow( $row['stock'],5),
            ];
        }
        return $results;
    }

    private function isStockLow($stock,$umbralLow){
        return $stock < $umbralLow;
    }
}
