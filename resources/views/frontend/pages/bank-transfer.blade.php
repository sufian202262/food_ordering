@extends('frontend.layouts.master')

@section('content')
<section class="fp__breadcrumb" style="background: url({{ asset(config('settings.breadcrumb')) }});">
    <div class="fp__breadcrumb_overlay">
        <div class="container">
            <div class="fp__breadcrumb_text">
                <h1>Bank Transfer</h1>
                <ul>
                    <li><a href="{{ url('/') }}">home</a></li>
                    <li><a href="javascript:;">Bank Transfer</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="fp__payment_page mt_100 xs_mt_70 mb_100 xs_mb_70">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-3">Pay via Bank Transfer</h4>
                        <p class="text-muted">Transfer the total amount to the bank account below and submit your transfer details.</p>
                        <ul>
                            <li><strong>Account Name:</strong> {{ config('gatewaySettings.bank_account_name', 'Your Company Name') }}</li>
                            <li><strong>Account Number:</strong> {{ config('gatewaySettings.bank_account_number', '0000000000') }}</li>
                            <li><strong>Bank Name:</strong> {{ config('gatewaySettings.bank_name', 'Your Bank Name') }}</li>
                            <li><strong>Branch:</strong> {{ config('gatewaySettings.bank_branch', 'Main Branch') }}</li>
                        </ul>

                        <form action="{{ route('bank.submit') }}" method="POST" class="mt-3">
                            @csrf
                            <div class="form-group mb-3">
                                <label>Your Account Name</label>
                                <input type="text" name="account_name" class="form-control" placeholder="e.g., John Doe">
                            </div>
                            <div class="form-group mb-3">
                                <label>Your Account Number</label>
                                <input type="text" name="account_number" class="form-control" placeholder="e.g., 1234567890">
                            </div>
                            <div class="form-group mb-3">
                                <label>Transfer Reference / Transaction ID</label>
                                <input type="text" name="trx_ref" class="form-control" placeholder="e.g., TXN123456">
                            </div>
                            <div class="form-group mb-3">
                                <label>Amount (BDT)</label>
                                <input type="number" name="amount" class="form-control" step="0.01" min="1" value="{{ session('grand_total') }}">
                            </div>
                            <button class="common_btn" type="submit">Submit Payment</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 mt_25">
                <div class="fp__cart_list_footer_button">
                    <h6>Note</h6>
                    <p class="mb-0">Your order will be marked as <strong>pending</strong> until we verify the bank transfer.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
