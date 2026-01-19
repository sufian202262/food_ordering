@extends('frontend.layouts.master')

@section('content')
    <!--=============================
        BREADCRUMB START
    ==============================-->
    <section class="fp__breadcrumb" style="background: url({{ config('settings.breadcrumb') }});">
        <div class="fp__breadcrumb_overlay">
            <div class="container">
                <div class="fp__breadcrumb_text">
                    <h1>sign up</h1>
                    <ul>
                        <li><a href="{{ url('/') }}">home</a></li>
                        <li><a href="javascript:;">sign up</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
    <!--=============================
        BREADCRUMB END
    ==============================-->


    <!--=========================
        SIGN UP START
    ==========================-->
    <section class="fp__signup" style="background: url({{ asset('frontend/images/login_bg.jpg') }});">
        <div class="fp__signup_overlay pt_125 xs_pt_95 pb_100 xs_pb_70">
            <div class=" container">
                <div class="row wow fadeInUp" data-wow-duration="1s">
                    <div class="col-xxl-5 col-xl-6 col-md-9 col-lg-7 m-auto">
                        <div class="fp__login_area">
                            <h2>Welcome back!</h2>
                            <p>sign up to continue</p>
                            <form method="POST" action="{{ route('register') }}">
                                @csrf
                                <div class="row">
                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>name</label>
                                            <input type="text" placeholder="Name" name="name" value="{{ old('name') }}">
                                        </div>
                                    </div>

                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>email</label>
                                            <input type="email" name="email" placeholder="Email" value="{{ old('email') }}">
                                        </div>
                                    </div>


                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>password</label>
                                            <input type="password" name="password" placeholder="Password">
                                        </div>
                                    </div>
                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>confirm password</label>
                                            <input type="password" name="password_confirmation" placeholder="Confirm Password">
                                        </div>
                                    </div>

                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>area</label>
                                            <select name="area" class="form-control">
                                                <option value="">Select Area</option>
                                                @foreach ($deliveryAreas as $area)
                                                    <option value="{{ $area->id }}" @selected(old('area')==$area->id)>{{ $area->area_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-xl-6">
                                        <div class="fp__login_imput">
                                            <label>first name</label>
                                            <input type="text" name="first_name" placeholder="First Name" value="{{ old('first_name') }}">
                                        </div>
                                    </div>
                                    <div class="col-xl-6">
                                        <div class="fp__login_imput">
                                            <label>last name</label>
                                            <input type="text" name="last_name" placeholder="Last Name" value="{{ old('last_name') }}">
                                        </div>
                                    </div>

                                    <div class="col-xl-6">
                                        <div class="fp__login_imput">
                                            <label>phone</label>
                                            <input type="text" name="phone" placeholder="Phone" value="{{ old('phone') }}">
                                        </div>
                                    </div>
                                    <div class="col-xl-6">
                                        <div class="fp__login_imput">
                                            <label>address type</label>
                                            <div style="display:flex;gap:14px;align-items:center;">
                                                <label style="display:flex;gap:6px;align-items:center;">
                                                    <input type="radio" name="type" value="home" {{ old('type','home')=='home' ? 'checked' : '' }}> home
                                                </label>
                                                <label style="display:flex;gap:6px;align-items:center;">
                                                    <input type="radio" name="type" value="office" {{ old('type')=='office' ? 'checked' : '' }}> office
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <label>address</label>
                                            <textarea name="address" rows="3" placeholder="Full Address">{{ old('address') }}</textarea>
                                        </div>
                                    </div>

                                    <div class="col-xl-12">
                                        <div class="fp__login_imput">
                                            <button type="submit" class="common_btn">Register</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            <p class="or"><span>or</span></p>

                            <p class="create_account">Dont’t have an aceount ? <a href="{{ route('login') }}">login</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--=========================
        SIGN UP END
    ==========================-->
@endsection
