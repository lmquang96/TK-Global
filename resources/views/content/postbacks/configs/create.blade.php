@extends('layouts/contentNavbarLayout')

@section('title', 'Postback')
@section('page-title')
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb breadcrumb-style1 mb-0">
      <li class="breadcrumb-item active">
        <a href="javascript:void(0);">Postback</a>
      </li>
    </ol>
  </nav>
@endsection

@section('page-style')
  @vite('resources/assets/vendor/scss/pages/page-icons.scss')
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select-5@1.0.1/css/bootstrap-select.min.css">
@endsection

@section('content')

  <!-- Text alignment -->
  <div class="row mb-6">
    <div class="">
      <div class="card mb-4">
        <div class="card-body">
          <h5 class="card-header">Thêm Postback</h5>
          <div class="card-body pt-4">
            <form method="POST" action="{{ route('postbacks.configs.store') }}">
              @csrf
              @if ($errors->any())
                {!! implode(
                    '',
                    $errors->all('<label style="color: #ff3e1d; font-size: 85%; margin-bottom: 0.25rem;">:message</label>'),
                ) !!}
              @endif
              @if (Session::has('message'))
                <label
                  style="color: #198754; font-size: 85%; margin-bottom: 0.25rem;">{{ \Session::get('message') }}</label>
              @endif
              <div class="row g-6">
                <div class="col-md-6">
                  <label for="name" class="form-label">Tên</label>
                  <input class="form-control" type="text" id="name" name="name" value="{{ old('name', '') }}"
                    placeholder="Nhập tên postback  " />
                </div>
                <div class="col-md-6">
                  <label for="campagin_id" class="form-label">Chiến dịch</label>
                  <select id="campagin_id" class="selectpicker" name="campagin_id" data-live-search="true"
                    data-style="btn-default">
                    <option value="shopee" data-tokens="shopee">Shopee</option>
                    <option value="tiktok" data-tokens="tiktok">Tiktok</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="method" class="form-label">HTTP Method</label>
                  @php $selectedMethod = old('method', 'GET'); @endphp
                  <select id="method" class="select2 form-select" name="method">
                    <option value="GET" {{ $selectedMethod === 'GET' ? 'selected' : '' }}>GET</option>
                    <option value="POST" {{ $selectedMethod === 'POST' ? 'selected' : '' }}>POST</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="url" class="form-label">Postback URL</label>
                  <input class="form-control" type="text" name="url" id="url" value="{{ old('url', '') }}"
                    placeholder="Nhập dường dẫn postback" />
                </div>
                <div class="col-md-6">
                  <label for="events" class="form-label">Events</label>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events[]" value="conversion.created"
                      {{ !in_array('conversion.created', old('events', [])) ? '' : 'checked' }} />
                    <label class="form-check-label">
                      Conversion Created
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events[]" value="conversion.approved"
                      {{ !in_array('conversion.approved', old('events', [])) ? '' : 'checked' }} />
                    <label class="form-check-label">
                      Conversion Approved
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="events[]" value="conversion.rejected"
                      {{ !in_array('conversion.rejected', old('events', [])) ? '' : 'checked' }} />
                    <label class="form-check-label">
                      Conversion Rejected
                    </label>
                  </div>
                </div>
              </div>
              <div class="mt-6">
                <button type="submit" class="btn btn-primary me-3">Lưu</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Text alignment -->
  <!-- Toast with Placements -->
  <x-toast type="info" message="Đăng ký rút tiền thành công!" />
  <!-- Toast with Placements -->

  <!--/ Card layout -->
@endsection
@section('page-script')
  <script src="https://cdn.jsdelivr.net/npm/bootstrap-select-5@1.0.1/js/bootstrap-select.min.js"></script>
  <script>
    $(document).ready(function() {
      $(".selectpicker").selectpicker();
    });
  </script>
@endsection
