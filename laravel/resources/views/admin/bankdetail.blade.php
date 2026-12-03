@extends('Layout.admindashboard')

@section('css')
@endsection

@section('content')

<div class="content-wrapper">

    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-home"></i>
            </span>
            M-Pesa Setup
        </h3>
    </div>

    <div class="row">
        <div class="col-lg-6 grid-margin stretch-card">

            <div class="card">

                <div class="card-body">

                    <h4 class="card-title">M-Pesa Business Details</h4>

                    <form id="bankdetail" method="POST" enctype="multipart/form-data">

                        @csrf

                        <input type="hidden" name="id" value="1">

                        <div class="form-group">
                            <label>Business Name</label>
                            <input
                                type="text"
                                class="form-control"
                                name="holdername"
                                placeholder="Business Name"
                                value="{{ $bank->account_holder_name ?? '' }}">
                        </div>

                        <div class="form-group">
                            <label>M-Pesa Number / Till Number</label>
                            <input
                                type="text"
                                class="form-control"
                                name="mobile_no"
                                placeholder="07XXXXXXXX or Till Number"
                                value="{{ $bank->mobile_no ?? '' }}">
                        </div>

                        <div class="form-group">
                            <label>QR Code (Optional)</label>
                            <input
                                type="file"
                                class="form-control"
                                name="barcode">
                        </div>

                        @if(isset($bank) && !empty($bank->barcode))
                            <div class="mb-3">
                                <img
                                    src="{{ asset($bank->barcode) }}"
                                    class="img-fluid border"
                                    style="max-width:250px;">
                            </div>
                        @endif

                        <button type="submit" class="btn btn-success">
                            Save M-Pesa Details
                        </button>

                    </form>

                </div>

            </div>

        </div>
    </div>

</div>

@endsection

@section('js')

<script>

$('#bankdetail').on('submit', function(e){

    e.preventDefault();

    let formData = new FormData(this);

    apex(
        "POST",
        "{{ url('admin/api/bankdetail') }}",
        formData,
        this,
        "/admin/bank-detail",
        "#"
    );

});

</script>

@endsection