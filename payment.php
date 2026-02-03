<?php
/* ================= MPESA STK PUSH HANDLER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mpesa'])) {

    header("Content-Type: application/json");

    $phone  = $_POST['phone'];
    $amount = $_POST['amount'];

    /* --- SAFARICOM CREDENTIALS --- */
    $consumerKey    = "YOUR_CONSUMER_KEY";
    $consumerSecret = "YOUR_CONSUMER_SECRET";
    $shortCode      = "174379"; // or your Paybill
    $passKey        = "YOUR_PASSKEY";
    $callbackUrl    = "https://yourdomain.com/payment.php";

    $timestamp = date("YmdHis");
    $password  = base64_encode($shortCode.$passKey.$timestamp);

    /* --- ACCESS TOKEN --- */
    $tokenUrl = "https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials";
    $credentials = base64_encode($consumerKey.":".$consumerSecret);

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Basic $credentials"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = json_decode(curl_exec($ch));
    curl_close($ch);

    $accessToken = $result->access_token;

    /* --- STK PUSH REQUEST --- */
    $stkUrl = "https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest";

    $data = [
        "BusinessShortCode" => $shortCode,
        "Password" => $password,
        "Timestamp" => $timestamp,
        "TransactionType" => "CustomerPayBillOnline",
        "Amount" => $amount,
        "PartyA" => $phone,
        "PartyB" => $shortCode,
        "PhoneNumber" => $phone,
        "CallBackURL" => $callbackUrl,
        "AccountReference" => "Suba Fresh Fry",
        "TransactionDesc" => "Food Payment"
    ];

    $ch = curl_init($stkUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $accessToken",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    curl_close($ch);

    echo $response;
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment | Suba Fresh Fry</title>

<!-- Bootstrap -->
<link href="bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

</head>
<body class="bg-light">

<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">

      <div class="card shadow border-0">
        <div class="card-header bg-primary text-white text-center">
          <h4 class="mb-0">Secure Payment</h4>
          <small>Suba Fresh Fry</small>
        </div>

        <div class="card-body p-4">

          <!-- TOTAL -->
          <div class="alert alert-info text-center">
            <h6>Total Amount to Pay</h6>
            <h3 class="fw-bold">KES 2,500</h3>
          </div>

          <div class="accordion" id="paymentMethods">

            <!-- MPESA -->
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button" data-bs-toggle="collapse" data-bs-target="#mpesa">
                  <i class="fas fa-mobile-screen me-2 text-success"></i> M-Pesa / Mobile Money
                </button>
              </h2>
              <div id="mpesa" class="accordion-collapse collapse show">
                <div class="accordion-body">

                  <input type="text" id="phone" class="form-control mb-3" placeholder="2547XXXXXXXX">

                  <button class="btn btn-success w-100" onclick="stkPush()">
                    <i class="fas fa-paper-plane me-2"></i> Pay with M-Pesa
                  </button>

                </div>
              </div>
            </div>

            <!-- PAYPAL -->
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#paypal">
                  <i class="fab fa-paypal me-2 text-primary"></i> PayPal
                </button>
              </h2>
              <div id="paypal" class="accordion-collapse collapse">
                <div class="accordion-body">
                  <button class="btn btn-primary w-100">
                    <i class="fab fa-paypal me-2"></i> Pay with PayPal
                  </button>
                </div>
              </div>
            </div>

            <!-- BANK -->
            <div class="accordion-item">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#bank">
                  <i class="fas fa-university me-2"></i> Bank Transfer
                </button>
              </h2>
              <div id="bank" class="accordion-collapse collapse">
                <div class="accordion-body">
                  <ul class="list-group">
                    <li class="list-group-item"><i class="fas fa-building-columns me-2"></i> KCB Bank</li>
                    <li class="list-group-item"><i class="fas fa-building-columns me-2"></i> Equity Bank</li>
                    <li class="list-group-item"><i class="fas fa-building-columns me-2"></i> Standard Chartered</li>
                  </ul>
                </div>
              </div>
            </div>

          </div>

        </div>

        <div class="card-footer text-center text-muted">
          🔒 Secure & Trusted Payments
        </div>
      </div>

    </div>
  </div>
</div>

<script src="bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>

<script>
function stkPush() {
  let phone = document.getElementById("phone").value;

  if (!phone) {
    alert("Enter phone number");
    return;
  }

  let form = new FormData();
  form.append("mpesa", "1");
  form.append("phone", phone);
  form.append("amount", 2500);

  fetch("payment.php", {
    method: "POST",
    body: form
  })
  .then(res => res.json())
  .then(() => {
    alert("STK Push sent. Check your phone!");
  })
  .catch(() => {
    alert("Payment failed.");
  });
}
</script>

</body>
</html>
