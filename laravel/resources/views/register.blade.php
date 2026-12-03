@extends('Layout.usergame2')

@section('content')

<div class="active" id="via-email">
    <form class="register-form row w-75"
        style="margin:100px auto 0 auto;color:white!important;"
        action="/auth/register"
        method="POST"
        id="registerViaEmailForm">

        @csrf


        <h2 class="text-center mb-4">Register</h2>

        <!-- Kenya Default Values -->
        <input type="hidden" name="country" value="KE">
        <input type="hidden" name="currency" value="KES">
        <input type="hidden" name="register_type" value="3">

        <!-- Name -->
        <div class="col-md-6 col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        badge
                    </span>
                </span>

                <input
                    type="text"
                    class="form-control"
                    name="name"
                    id="name"
                    placeholder="Full Name"
                    required>
            </div>
        </div>

        <!-- Gender -->
        <div class="col-md-6 col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        male
                    </span>
                </span>

                <select class="form-select" name="gender" id="gender">
                    <option value="male" selected>Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
        </div>

        <!-- Phone -->
        <div class="col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        smartphone
                    </span>
                </span>

                <input
                    type="number"
                    class="form-control"
                    id="mobile"
                    name="mobile"
                    placeholder="Phone Number"
                    required>
            </div>
        </div>

        <!-- Email -->
        <div class="col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        mail
                    </span>
                </span>

                <input
                    type="email"
                    class="form-control"
                    id="reg_email"
                    name="email"
                    placeholder="Email Address"
                    required>
            </div>
        </div>

        <!-- Password -->
        <div class="col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        lock
                    </span>
                </span>

                <input
                    type="password"
                    class="form-control"
                    id="regpassword"
                    name="password"
                    placeholder="Password"
                    required>

                <span class="material-symbols-outlined input-ico" id="view_password_register">
                    visibility_off
                </span>
            </div>
        </div>

        <!-- Referral Code -->
        <div class="col-12">
            <div class="input-group mb-3 promocode align-items-center">
                <span class="input-group-text">
                    <span class="material-symbols-outlined">
                        settings
                    </span>
                </span>

                <input
                    type="text"
                    class="form-control"
                    id="promo_code"
                    name="promocode"
                    placeholder="Referral Code (Optional)"
                    value="{{ isset($_GET['refer']) ? $_GET['refer'] : '' }}"
                    {{ isset($_GET['refer']) ? 'readonly' : '' }}>
            </div>

            <label id="promo_code_error" class="error"></label>
        </div>

        <!-- Terms -->
        <div class="col-12">
            <div class="checks-bg">
                <div class="pretty p-svg p-thick">

                    <input type="checkbox" id="email_policy" checked required>

                    <div class="state">

                        <svg class="svg svg-icon" viewBox="0 0 20 20">
                            <path
                                d="M7.629,14.566c0.125,0.125,0.291,0.188,0.456,0.188c0.164,0,0.329-0.062,0.456-0.188l8.219-8.221c0.252-0.252,0.252-0.659,0-0.911c-0.252-0.252-0.659-0.252-0.911,0l-7.764,7.763L4.152,9.267c-0.252-0.251-0.66-0.251-0.911,0c-0.252,0.252-0.252,0.66,0,0.911L7.629,14.566z"
                                style="fill:white;">
                            </path>
                        </svg>

                        <label>
                            I confirm that I am at least 18 years old and agree to the site rules.
                        </label>

                    </div>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="col-12 text-center">

            <button
                type="submit"
                class="btn orange-btn md-btn custm-btn-2 mt-3 registerSubmit"
                id="register_via_email">

                START GAME

            </button>

        </div>

    </form>
</div>
@endsection