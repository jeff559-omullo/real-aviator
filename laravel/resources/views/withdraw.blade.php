@extends('Layout.usergame')

@section('content')

<div class="container py-4">

    <div class="card bg-dark border-0 shadow">

        <div class="card-header text-center bg-warning">
            <h4 class="mb-0 text-dark">
                M-Pesa Withdrawal
            </h4>
        </div>

        <div class="card-body">

            @if(isset($_GET['msg']) && $_GET['msg']=="Success")
                <div class="alert alert-success">
                    Withdrawal request submitted successfully.
                </div>
            @endif

            @if(isset($_GET['msg']) && $_GET['msg']=="insufficient")
                <div class="alert alert-danger">
                    The requested amount is greater than your available balance.
                </div>
            @endif

            @if(isset($_GET['msg']) && $_GET['msg']=="error")
                <div class="alert alert-danger">
                    Unable to process withdrawal. Check the amount and M-Pesa number.
                </div>
            @endif

            <div class="mb-4 text-center">

                <h5 class="text-white">
                    Available Balance
                </h5>

                <h2 class="text-warning">
                    KES <span id="availableBalance">{{ number_format(wallet(user('id'),'num'),2) }}</span>
                </h2>

            </div>

            <form action="/insert/withdrawal" method="POST" id="withdrawForm">

                @csrf

                <div class="mb-3">

                    <label class="form-label text-white" for="withdrawAmount">
                        Amount (KES)
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="withdrawAmount"
                        name="amount"
                        min="10"
                        step="0.01"
                        placeholder="Enter amount"
                        required>

                    <small class="text-danger d-none" id="amountError">
                        Amount cannot exceed your available balance.
                    </small>

                </div>

                <div class="mb-3">

                    <label class="form-label text-white" for="withdrawMobile">
                        M-Pesa Phone Number
                    </label>

                    <input
                        type="tel"
                        class="form-control"
                        id="withdrawMobile"
                        name="mobile"
                        pattern="^(0(7|1)[0-9]{8}|254(7|1)[0-9]{8}|\+254(7|1)[0-9]{8})$"
                        placeholder="07XXXXXXXX or 01XXXXXXXX"
                        value="{{ isset($bank) ? $bank->mobile_no : '' }}"
                        required>

                    <small class="text-light">
                        Use 07XXXXXXXX, 01XXXXXXXX, 254..., or +254....
                    </small>

                </div>

                <button
                    type="submit"
                    class="btn btn-warning w-100"
                    id="withdrawSubmit">

                    Withdraw to M-Pesa

                </button>

            </form>

        </div>

    </div>

</div>

@endsection

@section('js')
<script>
const availableBalance = {{ (float) wallet(user('id'), 'num') }};
const withdrawAmount = document.getElementById('withdrawAmount');
const amountError = document.getElementById('amountError');
const withdrawSubmit = document.getElementById('withdrawSubmit');

withdrawAmount.addEventListener('input', function () {
    const amount = parseFloat(this.value || 0);
    const insufficient = amount > availableBalance;

    amountError.classList.toggle('d-none', !insufficient);
    withdrawSubmit.disabled = insufficient;
});

document.getElementById('withdrawForm').addEventListener('submit', function (event) {
    const amount = parseFloat(withdrawAmount.value || 0);

    if (amount < 10) {
        event.preventDefault();
        alert('Minimum withdrawal amount is KES 10.');
    } else if (amount > availableBalance) {
        event.preventDefault();
        alert('Insufficient balance.');
    }
});
</script>
@endsection