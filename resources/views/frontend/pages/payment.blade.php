@extends('frontend.layouts.master')

@section('content')
    <!--=============================
        BREADCRUMB START
    ==============================-->
    <section class="fp__breadcrumb" style="background: url({{ asset(config('settings.breadcrumb')) }});">
        <div class="fp__breadcrumb_overlay">
            <div class="container">
                <div class="fp__breadcrumb_text">
                    <h1>payment</h1>
                    <ul>
                        <li><a href="{{ url('/') }}">home</a></li>
                        <li><a href="javascript:;">payment</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    <!--=============================
        BREADCRUMB END
    ==============================-->


    <!--============================
        PAYMENT PAGE START
    ==============================-->
    <section class="fp__payment_page mt_100 xs_mt_70 mb_100 xs_mb_70">
        <div class="container">
            <h2>Choose Your Payment Gateway</h2>
            <div class="row">
                <div class="col-lg-8">
                    <div class="fp__payment_area">
                        <div class="row">
                        
                        <!-- 
                        @if(config('gatewaySettings.paypal_status'))
                        <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                            <a class="fp__single_payment payment-card" data-name="paypal" data-bs-toggle="modal" data-bs-target="#exampleModal"
                                href="#">
                                <img src="{{ asset(config('gatewaySettings.paypal_logo')) }}" alt="payment method" class="img-fluid w-100">
                            </a>
                        </div>
                        @endif
-->
                        <!-- Stripe payment gateway -->
                        @if(config('gatewaySettings.stripe_status'))
                            <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                                <a class="fp__single_payment payment-card" data-name="stripe" data-bs-toggle="modal" data-bs-target="#exampleModal"
                                    href="#">
                                    <img src="{{ asset(config('gatewaySettings.stripe_logo')) }}" alt="payment method" class="img-fluid w-100">
                                </a>
                            </div>
                        @endif

                        <!-- SSLCommerz -->
                        <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                            <a class="fp__single_payment payment-card" data-name="sslcommerz" href="#">
                                <img src="{{ asset('frontend/images/sslcommerz.png') }}" alt="SSLCommerz" class="img-fluid w-100">
                            </a>
                        </div>

                        <!--
                        @if(config('gatewaySettings.razorpay_status'))

                            <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                                <a class="fp__single_payment payment-card" data-name="razorpay" data-bs-toggle="modal" data-bs-target="#exampleModal"
                                    href="#">
                                    <img src="{{ asset(config('gatewaySettings.razorpay_logo')) }}" alt="payment method" class="img-fluid w-100">
                                </a>
                            </div>
                        @endif
                        -->
                        <!-- bKash -->
                        <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                            <a class="fp__single_payment payment-card" data-name="bkash" href="#">
                                <img src="{{ asset('frontend/images/bkash.png') }}" alt="bKash" class="img-fluid w-100">
                            </a>
                        </div>

                        <!-- Nagad -->
                        <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                            <a class="fp__single_payment payment-card" data-name="nagad" href="#">
                                <img src="{{ asset('frontend/images/nagad.png') }}" alt="Nagad" class="img-fluid w-100">
                            </a>
                        </div>

                        <!-- Bank Transfer -->
                        <div class="col-lg-3 col-6 col-sm-4 col-md-3 wow fadeInUp" data-wow-duration="1s">
                            <a class="fp__single_payment payment-card" data-name="bank" href="#">
                                <img src="{{ asset('frontend/images/bank.jpg') }}" alt="Bank Transfer" class="img-fluid w-100">
                            </a>
                        </div>

                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mt_25 wow fadeInUp" data-wow-duration="1s">
                    <div class="fp__cart_list_footer_button">
                        <h6>total cart</h6>
                        <p>subtotal: <span>{{ currencyPosition($subtotal) }}</span></p>
                        <p>delivery: <span>{{ currencyPosition($delivery) }}</span></p>
                        <p>discount: <span>{{ currencyPosition($discount) }}</span></p>
                        <p class="total"><span>total:</span> <span>{{ currencyPosition($grandTotal) }}</span></p>

                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function(){
            let selectedGateway = null;

            $('.payment-card').on('click', function(e){
                e.preventDefault();

                let paymentGateway = $(this).data('name');

                // For bKash, Nagad, and Bank, show amount confirmation modal
                if(['bkash','nagad','bank'].includes(paymentGateway)){
                    selectedGateway = paymentGateway;
                    $('#amountModalGateway').text(paymentGateway.charAt(0).toUpperCase() + paymentGateway.slice(1));
                    $('#paymentAmountModal').modal('show');
                } else {
                    // default behavior for other gateways
                    makePayment(paymentGateway);
                }
            });

            function makePayment(paymentGateway){
                $.ajax({
                        method: 'POST',
                        url: '{{ route("make-payment") }}',
                        data: {
                            payment_gateway: paymentGateway
                        },
                        beforeSend: function(){
                            showLoader();
                        },
                        success: function(response) {
                            window.location.href = response.redirect_url;
                        },
                        error: function(xhr, status, error){
                            let errors = xhr.responseJSON?.errors || {};
                            if(Object.keys(errors).length){
                                $.each(errors, function(index, value){
                                    toastr.error(value);
                                });
                            } else {
                                toastr.error('Payment could not be initiated.');
                            }
                        },
                        complete: function() {
                            // hideLoader();
                        }
                    })
            }

            $('#confirmAmountBtn').on('click', function(){
                if(selectedGateway){
                    $('#paymentAmountModal').modal('hide');
                    makePayment(selectedGateway);
                }
            });
        })
    </script>
@endpush

<!-- Amount Confirmation Modal -->
<div class="modal fade" id="paymentAmountModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Confirm Payment Amount</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Gateway: <strong id="amountModalGateway"></strong></p>
        <div class="form-group">
            <label>Amount to pay</label>
            <input type="text" class="form-control" value="{{ currencyPosition($grandTotal) }}" readonly>
            <small class="text-muted">This amount includes subtotal, delivery and discount.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="confirmAmountBtn">Confirm & Continue</button>
      </div>
    </div>
  </div>
  </div>
