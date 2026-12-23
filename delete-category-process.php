<?php
include "connection.php";

$id = $_GET["id"];

Database::iud(
    "DELETE FROM `category`
    WHERE
        `cat_id` = $id"
);

echo "Success";

