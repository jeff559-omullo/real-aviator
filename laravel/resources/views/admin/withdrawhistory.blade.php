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
            Withdrawal History
        </h3>
    </div>

    <div class="row">

        <div class="col-lg-12 grid-margin stretch-card">

            <div class="card">

                <div class="card-body">

                    <h4 class="card-title">
                        M-Pesa Withdrawal Requests
                    </h4>

                    <table class="table table-bordered table-striped">

                        <thead>

                            <tr>
                                <th>#</th>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>M-Pesa Number</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                        @if(count($history))

                            @foreach($history as $history)

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ appvalidate($history->userid) }}
                                </td>

                                <td>
                                    {{ appvalidate(userdetail($history->userid,'name')) }}
                                </td>

                                <td>
                                    {{ appvalidate($history->mobile_no) }}
                                </td>

                                <td>
                                    KES {{ number_format($history->amount,2) }}
                                </td>

                                <td>

                                    <span class="badge badge-{{ status($history->status,'recharge')['color'] }}">
                                        {{ status($history->status,'recharge')['name'] }}
                                    </span>

                                </td>

                                <td>
                                    {{ dformat($history->created_at,'d-m-Y H:i') }}
                                </td>

                                <td>

                                @if($history->status==0)

                                    <button
                                        class="btn btn-success btn-sm"
                                        onclick="approve('{{ $history->userid }}','{{ $history->id }}','{{ $history->amount }}')">

                                        Approve

                                    </button>

                                    <button
                                        class="btn btn-danger btn-sm"
                                        onclick="cancel('{{ $history->userid }}','{{ $history->id }}','{{ $history->amount }}')">

                                        Cancel

                                    </button>

                                @else

                                    <button
                                        class="btn btn-secondary btn-sm"
                                        disabled>

                                        {{ status($history->status,'recharge')['name'] }}

                                    </button>

                                @endif

                                </td>

                            </tr>

                            @endforeach

                        @else

                            <tr>

                                <td colspan="8" class="text-center">

                                    No withdrawal requests found.

                                </td>

                            </tr>

                        @endif

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection

@section('js')

<script>

function approve(userid,id,amount){

    let form = new FormData();

    form.append('userid',userid);
    form.append('id',id);
    form.append('amount',amount);
    form.append('_token','{{ csrf_token() }}');

    apex(
        "POST",
        "{{ url('admin/api/withdraw/success') }}",
        form,
        "",
        "/admin/withdrawal-history",
        "#"
    );

}

function cancel(userid,id,amount){

    let form = new FormData();

    form.append('userid',userid);
    form.append('id',id);
    form.append('amount',amount);
    form.append('_token','{{ csrf_token() }}');

    apex(
        "POST",
        "{{ url('admin/api/withdraw/cancel') }}",
        form,
        "",
        "/admin/withdrawal-history",
        "#"
    );

}

</script>

@endsection
