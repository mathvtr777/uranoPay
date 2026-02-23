<?php
require_once "c:/xampp/htdocs/uranoPAY/web/conectarbanco.php";
$conn = new mysqli($config["db_host"],$config["db_user"],$config["db_pass"],$config["db_name"]);
$res = $conn->query("SHOW COLUMNS FROM checkout_build");
while($r = $res->fetch_assoc()) echo $r["Field"]." - ".$r["Type"]."\n";
$conn->close();
?>
