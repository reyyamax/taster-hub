<?php
include "connection.php";

$food_id = $_GET["id"];

$food_rs = Database::search("SELECT * FROM `food` WHERE `id`='".$food_id."'");
$food_num = $food_rs->num_rows;

if($food_num == 1){

    $food_data = $food_rs->fetch_assoc();
    $status = $food_data["status_status_id"];

    if($status == 1){
        Database::iud("UPDATE `food` SET `status_status_id`='2' WHERE `id`='".$food_id."'");
        echo ("deactivated");
    }else if($status == 2){
        Database::iud("UPDATE `food` SET `status_status_id`='1' WHERE `id`='".$food_id."'");
        echo ("activated");
    }

}else{
    echo ("Something went wrong. Please try again later.");
}

?>