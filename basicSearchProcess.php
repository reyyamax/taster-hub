<?php
include "connection.php";

$txt = $_POST["t"];
$select = $_POST["s"];

$query = "SELECT * FROM `food` ";

if (!empty($txt) && $select == 0) {
    $query .= "WHERE `title` LIKE '%" . $txt . "%'";
} else if (empty($txt) && $select != 0) {
    $query .= "WHERE `category_cat_id`='" . $select . "'";
} else if (!empty($txt) && $select != 0) {
    $query .= "WHERE `title` LIKE '%" . $txt . "%' AND `category_cat_id`='" . $select . "'";
}

?>
<div class="col-12 mb-3">
    <div class="row border border-primary p-3 rounded-3 bg-light">
        <div class="col-12">
            <div class="row justify-content-center gap-4">


                <?php

                if ("0" != ($_POST["page"])) {
                    $pageno = $_POST["page"];
                } else {
                    $pageno = 1;
                }

                $food_rs = Database::search($query);
                $food_num = $food_rs->num_rows;

                $results_per_page = 5;
                $number_of_pages = ceil($food_num / $results_per_page);

                $page_results = ($pageno - 1) * $results_per_page;
                $selected_rs = Database::search($query . " LIMIT " . $results_per_page . " OFFSET " . $page_results . "");

                $food_num = $food_rs->num_rows;
                for ($x = 0; $x < $food_num; $x++) {
                    $food_data = $food_rs->fetch_assoc();
                ?>

                <div class="card col-12 col-md-6 col-lg-3 mt-3 mb-4 shadow-lg border-0 rounded">
                    <?php
                        $img_rs = Database::search("SELECT * FROM `food_image` WHERE `food_id`='" . $food_data["id"] . "'");
                        $img_data = $img_rs->fetch_assoc();
                        ?>

                    <img src="<?php echo $img_data["img_path"]; ?>" class="card-img-top img-fluid rounded-top"
                        style="height: 200px; object-fit: cover;" />
                    <div class="card-body text-center">
                        <h5 class="card-title fw-bold fs-5"><?php echo $food_data["title"]; ?></h5>
                        <span class="badge rounded-pill text-bg-info mb-2">New</span><br />
                        <span class="card-text text-primary fs-4">Rs. <?php echo $food_data["price"]; ?>
                            .00</span><br />

                        <?php
                            if ($food_data["qty"] > 0) {
                            ?>
                        <span class="card-text text-warning fw-bold">In Stock</span><br />
                        <span class="card-text text-success fw-bold"><?php echo $food_data["qty"]; ?> Items
                            Available</span><br /><br />
                        <a href='<?php echo "singleProductView.php?id=" . ($food_data["id"]); ?>'
                            class="btn btn-success w-100 mb-2">
                            Buy Now
                        </a>
                        <button class="btn btn-outline-dark w-100 mb-2"
                            onclick="addToCart(<?php echo $food_data['id']; ?>);">
                            <i class="bi bi-cart-plus-fill"></i>
                            Add to Cart
                        </button>
                        <?php
                            } else {
                            ?>
                        <span class="card-text text-danger fw-bold">Out Of Stock</span><br />
                        <span class="card-text text-danger fw-bold">00 Items Available</span><br /><br />
                        <a href='#' class="btn btn-secondary w-100 mb-2 disabled">
                            Buy Now
                        </a>
                        <button class="btn btn-outline-secondary w-100 mb-2 disabled">
                            <i class="bi bi-cart-plus-fill"></i>
                            Add to Cart
                        </button>
                        <?php
                            }

                            if (isset($_SESSION["u"])) {
                                $watchlist_rs = Database::search("SELECT * FROM `watchlist` WHERE `user_email`='" . $_SESSION["u"]["email"] . "' 
                                                            AND `food_id`='" . $food_data["id"] . "'");
                                $watchlist_num = $watchlist_rs->num_rows;

                                $heartClass = ($watchlist_num == 1) ? 'bi-heart-fill text-danger' : 'bi-heart text-dark';
                                $buttonText = ($watchlist_num == 1) ? 'Remove from Wishlist' : 'Add to Wishlist';
                            ?>
                        <button class="btn btn-outline-primary w-100"
                            onclick='addToWatchlist(<?php echo $food_data["id"]; ?>);'>
                            <i class="bi <?php echo $heartClass; ?>" id="heart<?php echo $food_data["id"]; ?>"></i>
                            <?php echo $buttonText; ?>
                        </button>
                        <?php
                            }
                            ?>
                    </div>
                </div>

                <?php
                }
                ?>

            </div>
        </div>
    </div>
</div>

<?php

?>

<div class="offset-2 offset-lg-3 col-8 col-lg-6 text-center mb-3">
    <nav aria-label="Page navigation example">
        <ul class="pagination pagination-lg justify-content-center">
            <li class="page-item">
                <a class="page-link" <?php if ($pageno <= 1) {
                    echo ("#");
                    } else {
                    ?> onclick="basicSearch(<?php echo ($pageno - 1); ?>);" ; <?php
                     } ?> aria-label="Previous">
                    <span aria-hidden="true">&laquo;</span>
                </a>
            </li>

            <?php
            for ($x = 1; $x <= $number_of_pages; $x++) {
                if ($x == $pageno) {
            ?>
            <li class="page-item active">
                <a class="page-link" onclick="basicSearch(<?php echo ($x); ?>);"><?php echo $x; ?></a>
            </li>
            <?php
                } else {
                ?>
            <li class="page-item">
                <a class="page-link" onclick="basicSearch(<?php echo ($x); ?>);"><?php echo $x; ?></a>
            </li>
            <?php
                }
            }
            ?>

            <li class="page-item">
                <a class="page-link" <?php if ($pageno >= $number_of_pages) {
                                            echo ("#");
                                        } else {
                                        ?> onclick="basicSearch(<?php echo ($pageno + 1); ?>);" ; <?php
                                           
                                        } ?> aria-label="Next">
                    <span aria-hidden="true">&raquo;</span>
                </a>
            </li>
        </ul>
    </nav>
</div>

</div>
</div>
</div>

<script src="script.js"></script>
<script src="bootstrap.js"></script>