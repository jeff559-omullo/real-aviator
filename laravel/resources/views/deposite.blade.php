@extends('Layout.usergame')

@section('content')

<div class="deposite-container">
    <div class="container">
        <div class="row justify-content-center">

            <div class="col-md-7">

                <div class="pay-tabs">
                    <a href="#" class="custom-tabs-link active">DEPOSIT</a>
                    <a href="/withdraw" class="custom-tabs-link">WITHDRAW</a>
                </div>

                <div class="pay-options">
                    <div class="deposite-box" style="display:block;">
                        <div class="d-box">
                            <div class="limit-txt">
                                Deposit Limits:
                                <span>Min KES {{ setting('min_recharge') }}</span>
                            </div>

                            <div id="depositStatus" class="alert d-none" role="alert"></div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="login-controls mt-3 rounded-pill h42">
                                        <label class="rounded-pill">
                                            <input type="number" id="depositAmount" class="form-control" min="10" max="250000" step="1" placeholder="Enter amount">
                                        </label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="login-controls mt-3 rounded-pill h42">
                                        <label class="rounded-pill">
                                            <input type="tel" id="depositPhone" class="form-control" pattern="^(0(7|1)[0-9]{8}|254(7|1)[0-9]{8}|\+254(7|1)[0-9]{8})$" placeholder="07XXXXXXXX or 01XXXXXXXX">
                                        </label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <button type="button" id="depositButton" class="register-btn rounded-pill w-100" onclick="depositMpesa()">
                                        Deposit via M-Pesa
                                    </button>
                                </div>
                            </div>

                            <p class="text-center mt-3 mb-0" style="font-size:12px; opacity:.75;">
                                Securely processed by ZetuPay. Confirm the M-Pesa prompt on your phone.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

@endsection

@section('js')
<script>
let depositPollTimer = null;

function showDepositStatus(message, type) {
    const box = document.getElementById('depositStatus');
    box.className = 'alert alert-' + type;
    box.textContent = message;
}

function depositMpesa() {
    const amount = document.getElementById('depositAmount').value;
    const phone = document.getElementById('depositPhone').value;

    if (!amount || Number(amount) < 10) {
        showDepositStatus('Enter an amount of at least KES 10.', 'danger');
        return;
    }
    if (!phone) {
        showDepositStatus('Enter a valid M-Pesa phone number.', 'danger');
        return;
    }

    const button = document.getElementById('depositButton');
    button.disabled = true;
    showDepositStatus('Sending M-Pesa prompt...', 'info');

    $.ajax({
        url: '/depositNow',
        type: 'POST',
        data: {
            amount: amount,
            phone: phone,
            _token: '{{ csrf_token() }}'
        },
        success: function(res) {
            if (res.success) {
                showDepositStatus('Check your phone and enter your M-Pesa PIN.', 'warning');
                checkZetuPayPayment(res.payment_key);
            } else {
                showDepositStatus(res.message || 'Deposit request failed.', 'danger');
                button.disabled = false;
            }
        },
        error: function(xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Deposit request failed.';
            showDepositStatus(message, 'danger');
            button.disabled = false;
        }
    });
}

function checkZetuPayPayment(paymentKey) {
    let attempts = 0;

    if (depositPollTimer) clearInterval(depositPollTimer);

    depositPollTimer = setInterval(function() {
        attempts++;

        $.ajax({
            url: '/check-payment',
            type: 'POST',
            data: {
                payment_key: paymentKey,
                _token: '{{ csrf_token() }}'
            },
            success: function(res) {
                if (res.success) {
                    clearInterval(depositPollTimer);
                    showDepositStatus('Payment successful. Your balance has been credited.', 'success');
                    document.getElementById('depositButton').disabled = false;
                    setTimeout(function() { location.reload(); }, 1500);
                } else if (res.message && res.message.indexOf('not completed') !== -1) {
                    clearInterval(depositPollTimer);
                    showDepositStatus(res.message, 'danger');
                    document.getElementById('depositButton').disabled = false;
                }
            }
        });

        if (attempts >= 24) {
            clearInterval(depositPollTimer);
            showDepositStatus('Verification timed out. Do not pay twice; refresh later or contact support.', 'warning');
            document.getElementById('depositButton').disabled = false;
        }
    }, 5000);
}
</script>
@endsection