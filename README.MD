# Caso de estudio - ¿Cómo abordaría una refactorización de Código PHP?
## Aspectos técnicos
- Proyecto con composer y autoload en estándar psr-4
- Ejecutado con versión de PHP 8.4
- Requiere instalación de dependencia dotenv con el comando `composer install`.
- En caso de tener problema con las rutas ejecutar `composer dump-autoload`
## Problemática
- Autor: Alexander Pacheco
- Bibliografía ejercicio: Autoría propia.

Enfrentarse a código heredado (legacy) es el verdadero dolor de cabeza de cualquier desarrollador.

Imagina que entras a trabajar hoy y el líder técnico te dice:

"El módulo de productos está fallando y es imposible de mantener. Necesito que lo arregles, pero no rompas nada".

Abres el archivo productos.php y te encuentras con esto:

```php
//productos.php
<?php
$conn = mysqli_connect('localhost', 'root', 'secret', 'mi_tienda');

$sql = "SELECT * FROM products LIMIT 10";
$result = mysqli_query($conn, $sql);

echo "<h1>Lista de Precios</h1>";
echo "<ul>";

while ($row = mysqli_fetch_assoc($result)) {
    $precio_final = $row['price'] * 1.21; 
    if ($row['stock'] < 5) {
        echo "<li style='color:red'>" . $row['name'] . " - $" . $precio_final . " (¡Poco Stock!)</li>";
    } else {
        echo "<li>" . $row['name'] . " - $" . $precio_final . "</li>";
    }
}
echo "</ul>";
?>
```

## Análisis
Antes de escribir una sola línea de código, necesitamos analizar qué está pasando aquí.

Primero debemos identificar las responsabilidades que este archivo está intentando manejar todas a la vez.

¿Podrías identificar al menos 3 tareas distintas que este script está realizando y que deberían estar separadas?

> 1. Infraestructura: Está conectándose a la base de datos
> 2. Realiza cálculos de lógica de negocio
> 3. Presenta información HTML

## Solución paso a paso
Vamos a arreglar esto paso a paso, empezando por los cimientos.

### 1. La Conexión
Necesitamos sacar esa conexión de ahí y encapsularla en su propia clase.

a. Separamos en una clase abstracta llamada Database. Esto con la finalidad de anticipar cambios entre bases de datos  MySQL, SQL Server o PostgreSQL, es decir, abstraer la implementación.

Justificación
>1. Se utiliza modificador de acceso protected para evitar cambios fuera de las clases.
>2. Es abstracto porque necesitaba definir las propiedades y una interface no lo permite.
>3. Es abstracto porque si deseo en un futuro implementar un logger, todas las implementaciones lo tendrán.
```php
<?php
namespace App\Database;

abstract class Database{
    protected $user;
    protected $password;
    protected $db_host;
    protected $db_schema_name;
    protected $conn;
    public abstract function open_database_connection();
    public abstract function close_database_connection();
    public abstract function begin_transaction();
    public abstract function commit();
    public abstract function rollback();
    public abstract function rawQuery($sql);
}
```

b. Como el ejercicio está implementando una solución basada en MySQL, se realiza una implementación de la clase Abstracta enfocada en MySQL.

Justificación
>1. Al heredar de Database solo utilizo los atributos, y no debo declararlos nuevamente
>2. Se implementa los métodos abstractos. Se reutiliza código

```php
<?php
namespace App\Database;

class MySQLDatabase extends Database{
    protected $conn;
    public function __construct($user,$password,$db_host,$db_schema_name)
    {
        $this->user = $user;
        $this->password = $password;
        $this->db_host = $db_host;
        $this->db_schema_name = $db_schema_name;
        $this->open_database_connection();
    }
    public function open_database_connection(){
        $this->conn = mysqli_connect($this->db_host, $this->user,$this->password, $this->db_schema_name);
    }
    public function close_database_connection(){
        // TODO
    }
    public function begin_transaction(){
        // TODO
    }
    public function commit(){
        // TODO
    }
    public function rollback(){
        // TODO
    }

    public function rawQuery($sql){
        $queryResult = mysqli_query($this->conn, $sql);
        $queryObject = [];
        while ($row = mysqli_fetch_assoc($queryResult)) {
            $queryObject[] = $row;
        }
        return $queryObject;
    }
}
```
>No importa qué base de datos usemos en el futuro, sabemos que siempre tendrá métodos para conectar, consultar y manejar transacciones.


### 2. Arquitectura en capas
Teniendo en cuenta la nueva clase MySQLDatabase, ¿cómo reescribiría esas líneas para conectar y ejecutar la consulta usando esta abstracción?

a. Creando un servicio

Justificación
>1. Es de bajo o débil acoplamiento ya que al inyectar como Dependencia la clase abstracta, no interesa cual es la base de datos implementada, siempre realizará lo mismo.
>2. Separa la lógica de negocio de la vista al realizar los cálculos dentro del servicio.
```php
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

```

El código original hacía esto:
```php
// Código sucio original (Extracto)
$conn = mysqli_connect('localhost', 'root', 'secret', 'mi_tienda');
$sql = "SELECT * FROM products LIMIT 10";
$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    $precio_final = $row['price'] * 1.21; 
    if ($row['stock'] < 5) {
        echo "<li style='color:red'>" . $row['name'] . " - $" . $precio_final . " (¡Poco Stock!)</li>";
    } else {
        echo "<li>" . $row['name'] . " - $" . $precio_final . "</li>";
    }
}
```

Con esta solución ahora tenemos esto
```php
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
```
