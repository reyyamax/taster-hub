/*
 * Taster Hub shared browser script
 *
 * PayHere local Sandbox / viva changes:
 * - exactly one saveInvoice() function
 * - exactly one payNow() function
 * - approved Buy Now payments create an invoice through saveInvoiceProcess.php
 * - chekout() opens checkOut.php, which handles cart payment/invoices
 */

/* ---------- Sign up ---------- */
function signup(event) {
  event.preventDefault();

  var form = new FormData();
  form.append("fname", document.getElementById("fname").value);
  form.append("lname", document.getElementById("lname").value);
  form.append("email", document.getElementById("email").value);
  form.append("mobile", document.getElementById("mobile").value);
  form.append("password", document.getElementById("password").value);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;

    var response = request.responseText.trim();
    if (response === "success") {
      document.getElementById("msg").innerHTML = "Registration Successfully";
      document.getElementById("msg").style.color = "green";
      document.getElementById("msgdiv").className = "d-block";

      setTimeout(function () {
        window.location.href = "signin.php";
      }, 5000);
    } else {
      document.getElementById("msg").innerHTML = response;
      document.getElementById("msg").style.color = "red";
      document.getElementById("msgdiv").className = "d-block";
    }
  };

  request.open("POST", "signupP.php", true);
  request.send(form);
}

/* ---------- Sign in ---------- */
function signIn(event) {
  event.preventDefault();

  var form = new FormData();
  form.append("e", document.getElementById("email2").value);
  form.append("p", document.getElementById("password2").value);
  form.append(
    "r",
    document.getElementById("rememberme").checked ? "true" : "false",
  );

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;

    var response = request.responseText.trim();
    if (response === "Success") {
      window.location.href = "home.php";
    } else {
      document.getElementById("msg1").innerHTML = response;
      document.getElementById("msgdiv1").classList.remove("d-none");
      document.getElementById("msgdiv1").classList.add("d-block");
    }
  };

  request.open("POST", "signinP.php", true);
  request.send(form);
}

/* ---------- Forgot / reset password ---------- */
var forgotPasswordModal;

function forgotPassword() {
  var email = document.getElementById("email2");
  var request = new XMLHttpRequest();

  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;

    var text = request.responseText.trim();
    if (text === "Success") {
      alert(
        "Verification code has sent successfully. Please check your Email.",
      );
      var modal = document.getElementById("fpmodal");
      forgotPasswordModal = new bootstrap.Modal(modal);
      forgotPasswordModal.show();
    } else {
      document.getElementById("msg1").innerHTML = text;
      document.getElementById("msgdiv1").className = "d-block";
    }
  };

  request.open(
    "GET",
    "forgotpass.php?e=" + encodeURIComponent(email.value),
    true,
  );
  request.send();
}

function showPassword1() {
  var textfield = document.getElementById("np");
  var button = document.getElementById("npb");
  textfield.type = textfield.type === "password" ? "text" : "password";
  button.innerHTML = textfield.type === "password" ? "Show" : "Hide";
}

function showPassword2() {
  var textfield = document.getElementById("rnp");
  var button = document.getElementById("rnpb");
  textfield.type = textfield.type === "password" ? "text" : "password";
  button.innerHTML = textfield.type === "password" ? "Show" : "Hide";
}

function resetpass() {
  var email = document.getElementById("email2").value;
  var newpassword = document.getElementById("np").value;
  var retypepassword = document.getElementById("rnp").value;
  var verification = document.getElementById("vcode").value;

  if (newpassword !== retypepassword) {
    alert("Passwords do not match.");
    return;
  }

  var form = new FormData();
  form.append("e", email);
  form.append("n", newpassword);
  form.append("r", retypepassword);
  form.append("v", verification);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;

    var response = request.responseText.trim();
    if (response === "Success") {
      alert("Password changed successfully");
      if (forgotPasswordModal) forgotPasswordModal.hide();
    } else {
      alert(response);
    }
  };

  request.open("POST", "resetpassP.php", true);
  request.send(form);
}

/* ---------- Sign out ---------- */
function signout() {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Success") {
      window.location.href = "home.php";
    }
  };

  request.open("GET", "signOutProcess.php", true);
  request.send();
}

/* ---------- Profile ---------- */
function changeProfileImg() {
  var img = document.getElementById("profileimage");
  if (!img) return;

  img.onchange = function () {
    var file = this.files[0];
    if (!file) return;
    document.getElementById("img").src = window.URL.createObjectURL(file);
  };
}

function updateProfile() {
  var image = document.getElementById("profileimage");
  var form = new FormData();

  form.append("f", document.getElementById("first_name").value);
  form.append("l", document.getElementById("last_name").value);
  form.append("m", document.getElementById("mobile").value);
  form.append("l1", document.getElementById("line1").value);
  form.append("l2", document.getElementById("line2").value);
  form.append("p", document.getElementById("province").value);
  form.append("d", document.getElementById("district").value);
  form.append("c", document.getElementById("city").value);
  form.append("pc", document.getElementById("pcode").value);
  if (image && image.files[0]) form.append("i", image.files[0]);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;

    var response = request.responseText.trim();
    if (response === "Updated" || response === "Saved") {
      alert("Profile updated successfully.");
      window.location.reload();
    } else if (response === "You have not selected any image.") {
      alert(response);
    } else {
      alert(response);
    }
  };

  request.open("POST", "updateProfileProcess.php", true);
  request.send(form);
}

/* ---------- Add category ---------- */
document.addEventListener("DOMContentLoaded", function () {
  var addBtn = document.getElementById("addCategoryBtn");
  var modalElement = document.getElementById("categoryModal");
  var saveBtn = document.getElementById("saveCategory");

  if (!addBtn || !modalElement || !saveBtn || !window.bootstrap) return;

  var categoryModal = new bootstrap.Modal(modalElement);

  addBtn.addEventListener("click", function () {
    document.getElementById("newCategoryName").value = "";
    categoryModal.show();
  });

  saveBtn.addEventListener("click", function () {
    var catName = document.getElementById("newCategoryName").value.trim();
    if (!catName) {
      alert("Please enter category name");
      return;
    }

    var xhr = new XMLHttpRequest();
    xhr.open("POST", "addcategoryprocess.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

    xhr.onload = function () {
      if (xhr.status !== 200) {
        alert("Server error: " + xhr.status);
        return;
      }

      var response = xhr.responseText.trim();
      if (response !== "success") {
        alert(response);
        return;
      }

      var select = document.getElementById("category");
      if (select) {
        var option = document.createElement("option");
        option.value = xhr.getResponseHeader("newId") || "";
        option.text = catName;
        option.selected = true;
        select.add(option);
      }

      alert("Category added successfully!");
      categoryModal.hide();
    };

    xhr.send("cat_name=" + encodeURIComponent(catName));
  });
});

/* ---------- Product images ---------- */
function changeProductImage() {
  var image = document.getElementById("imageuploader");
  if (!image) return;

  image.onchange = function () {
    var fileCount = image.files.length;
    if (fileCount <= 1) {
      for (var x = 0; x < fileCount; x++) {
        document.getElementById("i" + x).src = window.URL.createObjectURL(
          image.files[x],
        );
      }
    } else {
      alert(fileCount + " images selected. Please select one image.");
    }
  };
}

function changefoodImage() {
  changeProductImage();
}

/* ---------- Seller product actions ---------- */
function changeStatus(id) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    var response = request.responseText.trim();
    if (response === "deactivated" || response === "activated") {
      window.location.reload();
    } else {
      alert(response);
    }
  };

  request.open(
    "GET",
    "changeStatusProcess.php?id=" + encodeURIComponent(id),
    true,
  );
  request.send();
}

function sort1(x) {
  var search = document.getElementById("s");
  var time = document.getElementById("n").checked
    ? "1"
    : document.getElementById("o").checked
      ? "2"
      : "0";
  var qty = document.getElementById("h").checked
    ? "1"
    : document.getElementById("l").checked
      ? "2"
      : "0";

  var form = new FormData();
  form.append("s", search.value);
  form.append("t", time);
  form.append("q", qty);
  form.append("page", x);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      document.getElementById("sort").innerHTML = request.responseText;
    }
  };

  request.open("POST", "sortProcess.php", true);
  request.send(form);
}

function clearSort() {
  window.location.reload();
}

function sendid(id) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Success") {
      window.location.href = "updateProduct.php";
    } else {
      alert(request.responseText);
    }
  };

  request.open("GET", "sendIdProcess.php?id=" + encodeURIComponent(id), true);
  request.send();
}

function addfood() {
  var fd = new FormData();
  fd.append("category", document.getElementById("category").value);
  fd.append("title", document.getElementById("title").value);
  fd.append("qty", document.getElementById("qty").value);
  fd.append("cost", document.getElementById("cost").value);
  fd.append("dwc", document.getElementById("dwc").value);
  fd.append("doc", document.getElementById("doc").value);

  var imgs = document.getElementById("imageuploader").files;
  for (var i = 0; i < imgs.length; i++) fd.append("images[]", imgs[i]);

  var xhr = new XMLHttpRequest();
  xhr.open("POST", "addProductProcess.php", true);
  xhr.onreadystatechange = function () {
    if (xhr.readyState !== 4) return;

    try {
      var res = JSON.parse(xhr.responseText || "{}");
      if (res.status === "success") {
        showSuccessDialog();
      } else {
        alert("Error: " + (res.message || "Unknown error"));
      }
    } catch (error) {
      alert("Server response error:\n" + xhr.responseText);
    }
  };
  xhr.send(fd);
}

function showSuccessDialog() {
  if (window.bootstrap && typeof bootstrap.Modal === "function") {
    var wrapper = document.createElement("div");
    wrapper.innerHTML =
      '<div class="modal fade" tabindex="-1">' +
      '  <div class="modal-dialog modal-dialog-centered">' +
      '    <div class="modal-content p-3 text-center">' +
      '      <h5 class="mb-3 text-success">Product added successfully!</h5>' +
      '      <div class="d-grid gap-2">' +
      '        <button class="btn btn-primary" onclick="window.location.href=\'home.php\'">Go to Home</button>' +
      '        <button class="btn btn-outline-secondary" data-bs-dismiss="modal" id="addMoreBtn">Add More Products</button>' +
      "      </div>" +
      "    </div>" +
      "  </div>" +
      "</div>";

    var modalEl = wrapper.firstElementChild;
    document.body.appendChild(modalEl);
    var modal = new bootstrap.Modal(modalEl);
    modal.show();

    modalEl.addEventListener("click", function (event) {
      if (event.target.id === "addMoreBtn") {
        modal.hide();
        resetAddForm();
        setTimeout(function () {
          modalEl.remove();
        }, 300);
      }
    });
    return;
  }

  alert("Product added successfully!");
  resetAddForm();
}

function resetAddForm() {
  document.getElementById("category").value = "0";
  document.getElementById("title").value = "";
  document.getElementById("qty").value = "1";
  document.getElementById("cost").value = "";
  document.getElementById("dwc").value = "";
  document.getElementById("doc").value = "";

  var uploader = document.getElementById("imageuploader");
  if (uploader) uploader.value = "";

  var preview = document.getElementById("preview");
  if (preview) preview.src = "resources/add_p.png";
}

function removeProduct(id) {
  if (!confirm("Are you sure you want to remove this product?")) return;

  var xhr = new XMLHttpRequest();
  xhr.open("POST", "removeProduct.php", true);
  xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
  xhr.onload = function () {
    if (xhr.status !== 200) {
      alert("Request failed. Status: " + xhr.status);
      return;
    }

    var response = xhr.responseText.trim();
    if (response === "success") {
      alert("Product removed successfully!");
      var card = document.getElementById("product-" + id);
      if (card) card.remove();
    } else {
      alert("Failed to remove product! " + response);
    }
  };
  xhr.onerror = function () {
    alert("Request error. Could not connect to server.");
  };
  xhr.send("id=" + encodeURIComponent(id));
}

/* ---------- Search ---------- */
function basicSearch(x) {
  var txt = document.getElementById("basic_search_txt");
  var select = document.getElementById("basic_search_select");

  var form = new FormData();
  form.append("t", txt.value);
  form.append("s", select.value);
  form.append("page", x);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      document.getElementById("basicSearchResult").innerHTML =
        request.responseText;
    }
  };

  request.open("POST", "basicSearchProcess.php", true);
  request.send(form);
}

/* ---------- Cart ---------- */
function addToCart(id) {
  var xhr = new XMLHttpRequest();
  xhr.open("POST", "addToCartProcess.php", true);
  xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
  xhr.onreadystatechange = function () {
    if (xhr.readyState !== 4 || xhr.status !== 200) return;

    var msg = xhr.responseText.trim();
    if (window.Swal) {
      Swal.fire({
        icon: msg.toLowerCase().includes("success") ? "success" : "info",
        title: msg,
        showConfirmButton: false,
        timer: 1500,
      });
    } else {
      alert(msg);
    }
  };
  xhr.send("id=" + encodeURIComponent(id));
}

function changeQTY(id) {
  var qty = document.getElementById("qty_num").value;
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Updated") {
      window.location.reload();
    } else {
      alert(request.responseText);
    }
  };

  request.open(
    "GET",
    "cartQtyUpdateProcess.php?qty=" +
      encodeURIComponent(qty) +
      "&id=" +
      encodeURIComponent(id),
    true,
  );
  request.send();
}

function deleteFromCart(id) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Removed") {
      alert("Product removed from Cart.");
      window.location.reload();
    } else {
      alert(request.responseText);
    }
  };

  request.open(
    "GET",
    "deleteFromCartProcess.php?id=" + encodeURIComponent(id),
    true,
  );
  request.send();
}

function addToCarts(id) {
  var input = document.getElementById("qty_num" + id);
  var qty = input ? input.value : 1;
  var fd = new FormData();
  fd.append("food_id", id);
  fd.append("qty", qty);

  fetch("add_to_cart.php", { method: "POST", body: fd })
    .then(function (response) {
      return response.text();
    })
    .then(function (message) {
      alert(message);
    });
}

/* ---------- PayHere Buy Now: LOCAL SANDBOX / VIVA ---------- */
function saveInvoice(orderId, foodId, qtyOrEmail, legacyAmount, legacyQty) {
  /* Supports both the new 3-argument call and the old 5-argument call. */
  var qty = arguments.length >= 5 ? legacyQty : qtyOrEmail;
  qty = parseInt(qty, 10);

  if (!Number.isInteger(qty) || qty < 1) {
    alert("Invalid quantity. Please select at least 1 item.");
    return;
  }

  var form = new FormData();
  form.append("o", orderId);
  form.append("i", foodId);
  form.append("q", qty);

  fetch("saveInvoiceProcess.php", {
    method: "POST",
    body: form,
    credentials: "same-origin",
  })
    .then(function (response) {
      return response.text();
    })
    .then(function (text) {
      var result = text.trim();
      if (result.toLowerCase() !== "success") {
        throw new Error(result || "Could not create the invoice.");
      }
      window.location.href = "invoice.php?id=" + encodeURIComponent(orderId);
    })
    .catch(function (error) {
      console.error("saveInvoice error:", error);
      alert("Invoice save failed: " + error.message);
    });
}

function payNow(id) {
  var qtyInput =
    document.getElementById("qty_num" + id) ||
    document.getElementById("qty_num");
  var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;

  if (typeof payhere === "undefined") {
    alert("PayHere library is not loaded.");
    return;
  }

  fetch(
    "buyNowProcess.php?id=" +
      encodeURIComponent(id) +
      "&qty=" +
      encodeURIComponent(qty),
    { credentials: "same-origin" },
  )
    .then(function (response) {
      return response.text().then(function (text) {
        if (!response.ok) {
          throw new Error(text || "Could not start payment.");
        }
        try {
          return JSON.parse(text);
        } catch (error) {
          console.error("Invalid buyNowProcess.php JSON:", text, error);
          throw new Error(
            "Payment could not start because the server response is invalid.",
          );
        }
      });
    })
    .then(function (response) {
      if (response.status !== "success") {
        throw new Error(response.message || "Cannot start payment.");
      }

      var payment = {
        sandbox: response.sandbox === true,
        merchant_id: response.mid,
        return_url: response.return_url,
        cancel_url: response.cancel_url,
        notify_url: response.notify_url,
        order_id: response.order_id,
        items: response.item,
        amount: response.amount,
        currency: response.currency,
        hash: response.hash,
        first_name: response.fname,
        last_name: response.lname,
        email: response.email,
        phone: response.phone,
        address: response.address,
        city: response.city,
        country: response.country || "Sri Lanka",
        delivery_address: response.delivery_address,
        delivery_city: response.delivery_city,
        delivery_country: response.delivery_country,
      };

      payhere.onCompleted = function (completedOrderId) {
        saveInvoice(completedOrderId || response.order_id, id, qty);
      };

      payhere.onDismissed = function () {
        alert("Payment was dismissed.");
      };

      payhere.onError = function (error) {
        console.error("PayHere error:", error);
        alert("Payment error: " + error);
      };

      payhere.startPayment(payment);
    })
    .catch(function (error) {
      console.error("payNow error:", error);
      alert(error.message || "Could not start payment.");
    });
}

/* ---------- Invoice ---------- */
function loadMainImg(id) {
  var sample = document.getElementById("productImg" + id);
  var main = document.getElementById("mainImg");
  if (sample && main) {
    main.style.backgroundImage = "url(" + sample.src + ")";
  }
}

function printInvoice() {
  var page = document.getElementById("page");
  if (!page) {
    window.print();
    return;
  }

  var restorePage = document.body.innerHTML;
  document.body.innerHTML = page.innerHTML;
  window.print();
  document.body.innerHTML = restorePage;
  window.location.reload();
}

/* ---------- Feedback ---------- */
var m;

function addFeedback(id) {
  var feedbackModal = document.getElementById("feedbackmodal" + id);
  m = new bootstrap.Modal(feedbackModal);
  m.show();
}

function saveFeedback(id) {
  var type;
  if (document.getElementById("type1").checked) type = 1;
  else if (document.getElementById("type2").checked) type = 2;
  else if (document.getElementById("type3").checked) type = 3;

  var feedback = document.getElementById("feed");
  var form = new FormData();
  form.append("pid", id);
  form.append("t", type);
  form.append("f", feedback.value);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "success") {
      alert("Feedback saved.");
      if (m) m.hide();
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "saveFeedbackProcess.php", true);
  request.send(form);
}

/* ---------- Messages ---------- */
function send_msg() {
  var receiverMail = "0";
  var selectedUser = document.getElementById("select_user");

  if (!selectedUser || selectedUser.value === "0") {
    var receiver = document.getElementById("rmail");
    receiverMail = receiver ? receiver.innerHTML : "0";
  } else {
    receiverMail = selectedUser.value;
  }

  var msgTxt = document.getElementById("msg_txt");
  var form = new FormData();
  form.append("rm", receiverMail);
  form.append("mt", msgTxt.value);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "success") {
      alert("Message sent.");
      window.location.reload();
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "sendMsgProcess.php", true);
  request.send(form);
}

function viewMessage(email) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      document.getElementById("chat_box").innerHTML = request.responseText;
    }
  };
  request.open(
    "GET",
    "viewMsgProcess.php?e=" + encodeURIComponent(email),
    true,
  );
  request.send();
}

/* ---------- Admin verification ---------- */
var av;

function adminVerification() {
  var email = document.getElementById("email");
  var form = new FormData();
  form.append("e", email.value);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Success") {
      alert("Please take a look at your email to find the VERIFICATION CODE.");
      var modal = document.getElementById("verificationModal");
      av = new bootstrap.Modal(modal);
      av.show();
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "adminVerificationProcess.php", true);
  request.send(form);
}

function verify() {
  var code = document.getElementById("vcode");
  var form = new FormData();
  form.append("c", code.value);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Success") {
      if (av) av.hide();
      window.location.href = "adminPanel.php";
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "verificationProcess.php", true);
  request.send(form);
}

function blockUser(email) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    alert(request.responseText);
    window.location.reload();
  };
  request.open(
    "GET",
    "userBlockProcess.php?email=" + encodeURIComponent(email),
    true,
  );
  request.send();
}

var mm;
function viewMsgModal(email) {
  var modal = document.getElementById("userMsgModal" + email);
  mm = new bootstrap.Modal(modal);
  mm.show();
}

function blockProduct(id) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    alert(request.responseText);
    window.location.reload();
  };
  request.open(
    "GET",
    "productBlockProcess.php?id=" + encodeURIComponent(id),
    true,
  );
  request.send();
}

var pm;
function viewProductModal(id) {
  var modal = document.getElementById("viewProductModal" + id);
  pm = new bootstrap.Modal(modal);
  pm.show();
}

var cm;
function addNewCategory() {
  var modal = document.getElementById("addCategoryModal");
  cm = new bootstrap.Modal(modal);
  cm.show();
}

var vc;
var categoryEmail;
var categoryName;

function verifyCategory() {
  var verificationModal = document.getElementById(
    "addCategoryVerificationModal",
  );
  vc = new bootstrap.Modal(verificationModal);

  categoryEmail = document.getElementById("e").value;
  categoryName = document.getElementById("n").value;

  var form = new FormData();
  form.append("email", categoryEmail);
  form.append("name", categoryName);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "Success") {
      if (cm) cm.hide();
      vc.show();
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "addNewCategoryProcess.php", true);
  request.send(form);
}

function saveCategory() {
  var txt = document.getElementById("txt").value;
  var form = new FormData();
  form.append("t", txt);
  form.append("e", categoryEmail);
  form.append("n", categoryName);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "success") {
      if (vc) vc.hide();
      window.location.reload();
    } else {
      alert(request.responseText);
    }
  };

  request.open("POST", "saveCategoryProcess.php", true);
  request.send(form);
}

/* Keeps the legacy sendAdminMsg(email) contract and also works without email. */
function sendAdminMsg(email) {
  var txt = document.getElementById("msgtxt");
  var form = new FormData();
  form.append("t", txt.value);
  if (email) form.append("e", email);

  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      alert(request.responseText);
    }
  };

  request.open("POST", "sendAdminMsgProcess.php", true);
  request.send(form);
}

var cam;
function contactAdmin() {
  var modal = document.getElementById("contactAdmin");
  cam = new bootstrap.Modal(modal);
  cam.show();
}

function searchInvoice() {
  var txt = document.getElementById("searchtxt").value;
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      document.getElementById("viewArea").innerHTML = request.responseText;
    }
  };
  request.open(
    "GET",
    "searchInvoiceProcess.php?id=" + encodeURIComponent(txt),
    true,
  );
  request.send();
}

function findsellings() {
  var from = document.getElementById("from").value;
  var to = document.getElementById("to").value;
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState === 4 && request.status === 200) {
      document.getElementById("viewArea").innerHTML = request.responseText;
    }
  };
  request.open(
    "GET",
    "findSellingsProcess.php?f=" +
      encodeURIComponent(from) +
      "&t=" +
      encodeURIComponent(to),
    true,
  );
  request.send();
}

function changeInvoiceStatus(id) {
  var request = new XMLHttpRequest();
  request.onreadystatechange = function () {
    if (request.readyState !== 4 || request.status !== 200) return;
    if (request.responseText.trim() === "success") {
      window.location.reload();
    } else {
      alert(request.responseText);
    }
  };
  request.open(
    "GET",
    "changeInvoiceStatusProcess.php?id=" + encodeURIComponent(id),
    true,
  );
  request.send();
}

/* ---------- Cart checkout ---------- */
function saveCartInvoices(orderId) {
  var form = new FormData();
  form.append("o", orderId);

  fetch("saveCartInvoiceProcess.php", {
    method: "POST",
    body: form,
    credentials: "same-origin",
  })
    .then(function (response) {
      return response.text();
    })
    .then(function (text) {
      var result;
      try {
        result = JSON.parse(text);
      } catch (error) {
        throw new Error(text || "Could not create cart invoices.");
      }

      if (result.status !== "success") {
        throw new Error(result.message || "Could not create cart invoices.");
      }

      if (result.first_invoice_order_id) {
        window.location.href =
          "invoice.php?id=" + encodeURIComponent(result.first_invoice_order_id);
      } else {
        window.location.href = "purchasingHistory.php";
      }
    })
    .catch(function (error) {
      console.error("saveCartInvoices error:", error);
      alert("Cart invoice save failed: " + error.message);
    });
}

/* Existing cart buttons may call chekout(); send them to the full checkout page. */
function chekout() {
  window.location.href = "checkOut.php";
}

/* Kept for compatibility with pages that already build a PayHere payment object. */
function doCheckout(payment) {
  if (typeof payhere === "undefined") {
    alert("PayHere library is not loaded.");
    return;
  }

  payhere.onCompleted = function (orderId) {
    saveCartInvoices(orderId || payment.order_id);
  };

  payhere.onDismissed = function () {
    alert("Payment dismissed");
  };

  payhere.onError = function (error) {
    alert("Payment error: " + error);
  };

  payhere.startPayment(payment);
}
