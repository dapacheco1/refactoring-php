Enfrentarse a código heredado (legacy) es el verdadero "campo de batalla" del desarrollador PHP.

Imagina que entras a trabajar hoy y tu jefe te dice: "El módulo de productos está fallando y es imposible de mantener. Necesito que lo arregles, pero no rompas nada".

Abres el archivo productos.php y te encuentras con esto:

```php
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