@extends('backend.layouts.app')

@section('content')
@php
    // Prefer config → fallback to env → fallback to blank
    $fbEnabled = (int) get_setting('facebook_pixel') === 1;

    $pixelId = old('FACEBOOK_PIXEL_ID',
        config('services.facebook.pixel_id') ?? env('FACEBOOK_PIXEL_ID', '')
    );

    $accessToken = old('FACEBOOK_ACCESS_TOKEN',
        config('services.facebook.access_token') ?? env('FACEBOOK_ACCESS_TOKEN', '')
    );

    $testCode = old('FACEBOOK_TEST_EVENT_CODE',
        config('services.facebook.test_event_code') ?? env('FACEBOOK_TEST_EVENT_CODE', '')
    );

    $gaId = old('TRACKING_ID', env('TRACKING_ID', ''));
@endphp

<div class="row">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0 h6">{{ translate('Facebook Pixel Setting') }}</h5>
      </div>

      <div class="card-body">
        <form class="form-horizontal" action="{{ route('facebook_pixel.update') }}" method="POST">
          @csrf

          {{-- enable/disable --}}
          <div class="form-group row">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Facebook Pixel') }}</label>
            </div>
            <div class="col-md-7">
              <label class="aiz-switch aiz-switch-success mb-0">
                <input type="checkbox" name="facebook_pixel" value="1" {{ $fbEnabled ? 'checked' : '' }}>
                <span class="slider round"></span>
              </label>
            </div>
          </div>

          {{-- Pixel ID --}}
          <div class="form-group row">
            <input type="hidden" name="types[]" value="FACEBOOK_PIXEL_ID">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Facebook Pixel ID') }}</label>
            </div>
            <div class="col-md-7">
              <input
                type="text"
                class="form-control @error('FACEBOOK_PIXEL_ID') is-invalid @enderror"
                name="FACEBOOK_PIXEL_ID"
                value="{{ $pixelId }}"
                placeholder="{{ translate('Facebook Pixel ID') }}"
                required
              >
              @error('FACEBOOK_PIXEL_ID')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>

          {{-- Access Token (textarea) --}}
          <div class="form-group row">
            <input type="hidden" name="types[]" value="FACEBOOK_ACCESS_TOKEN">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Access Token for Conversion API') }}</label>
            </div>
            <div class="col-md-7">
              <div class="position-relative">
                <textarea
                  class="form-control @error('FACEBOOK_ACCESS_TOKEN') is-invalid @enderror"
                  name="FACEBOOK_ACCESS_TOKEN"
                  rows="3"
                  placeholder="{{ translate('Access Token for Conversion API') }}"
                  required>{{ $accessToken }}</textarea>
                @error('FACEBOOK_ACCESS_TOKEN')<div class="invalid-feedback">{{ $message }}</div>@enderror
                {{-- Optional: small helper to hide/show --}}
                <small class="text-muted d-block mt-1">
                  {{ translate('Paste the long System User token from Business Settings → System Users → Generate token') }}
                </small>
              </div>
            </div>
          </div>

          {{-- Test Event Code (optional) --}}
          <div class="form-group row">
            <input type="hidden" name="types[]" value="FACEBOOK_TEST_EVENT_CODE">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Facebook Test Event Code') }}</label>
            </div>
            <div class="col-md-7">
              <input
                type="text"
                class="form-control @error('FACEBOOK_TEST_EVENT_CODE') is-invalid @enderror"
                name="FACEBOOK_TEST_EVENT_CODE"
                value="{{ $testCode }}"
                placeholder="{{ translate('Facebook Test Event Code (optional)') }}"
              >
              @error('FACEBOOK_TEST_EVENT_CODE')<div class="invalid-feedback">{{ $message }}</div>@enderror
              <small class="text-muted">
                {{ translate('Keep empty in production. Use only while testing in Events Manager → Test Events.') }}
              </small>
            </div>
          </div>

          <div class="form-group mb-0 text-right">
            <button type="submit" class="btn btn-sm btn-primary">{{ translate('Save') }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Help card --}}
  <div class="col-md-6">
    <div class="card bg-gray-light">
      <div class="card-header">
        <h5 class="mb-0 h6">{{ translate('Please be careful when you are configuring Facebook pixel.') }}</h5>
      </div>
      <div class="card-body">
        <ul class="list-group mar-no">
          <li class="list-group-item text-dark">1. {{ translate('Log in to Facebook and go to your Ads Manager account.') }}</li>
          <li class="list-group-item text-dark">2. {{ translate('Open the Navigation Bar and select Events Manager.') }}</li>
          <li class="list-group-item text-dark">3. {{ translate('Copy your Pixel ID and paste it here. Use a System User Access Token for CAPI.') }}</li>
        </ul>
      </div>
    </div>
  </div>
</div>

{{-- Google Analytics block (unchanged, with safe default) --}}
<div class="row">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0 h6">{{ translate('Google Analytics Setting') }}</h5>
      </div>
      <div class="card-body">
        <form class="form-horizontal" action="{{ route('google_analytics.update') }}" method="POST">
          @csrf
          <div class="form-group row">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Google Analytics') }}</label>
            </div>
            <div class="col-md-7">
              <label class="aiz-switch aiz-switch-success mb-0">
                <input value="1" name="google_analytics" type="checkbox" @if (get_setting('google_analytics') == 1) checked @endif>
                <span class="slider round"></span>
              </label>
            </div>
          </div>

          <div class="form-group row">
            <input type="hidden" name="types[]" value="TRACKING_ID">
            <div class="col-lg-3">
              <label class="col-from-label">{{ translate('Tracking ID') }}</label>
            </div>
            <div class="col-md-7">
              <input
                type="text"
                class="form-control @error('TRACKING_ID') is-invalid @enderror"
                name="TRACKING_ID"
                value="{{ $gaId }}"
                placeholder="{{ translate('Tracking ID (e.g. G-XXXXXXXXXX)') }}"
                required
              >
              @error('TRACKING_ID')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>

          <div class="form-group mb-0 text-right">
            <button type="submit" class="btn btn-sm btn-primary">{{ translate('Save') }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
